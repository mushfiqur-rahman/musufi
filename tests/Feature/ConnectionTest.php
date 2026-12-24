<?php

namespace Tests\Feature;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Service;
use App\Models\ActivityLog;
use App\Models\CourierCheck;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Connections;
use App\Services\PaymentOptions;
use App\Services\Sms;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Outside services the owner connects in the admin. No test talks to the real ones. */
class ConnectionTest extends TestCase
{
    private const CHECKOUT = 'https://api.paystation.com.bd/checkout/1/abc';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function connect(Service $service, array $values): void
    {
        app(Connections::class)->save($service, true, $values);
    }

    private function connectPayStation(string $mode = 'live'): void
    {
        $this->connect(Service::PayStation, ['merchant_id' => '104-1', 'password' => 'pay-secret', 'mode' => $mode]);
    }

    private function owner(): User
    {
        $owner = User::factory()->staff()->create();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        return $owner;
    }

    private function checkout(array $changes = []): TestResponse
    {
        $this->app->forgetScopedInstances(); // A new visit, so not the cart of the page before.

        return $this->withSession(['cart' => [ProductVariant::factory()->create(['price' => 500])->id => 1]])
            ->post('/checkout', $this->addressForm(changes: $changes) + ['payment_method' => 'paystation']);
    }

    /** What PayStation answers about any payment. */
    private function payStationSays(string $status, int $amount = 560, string $trx = 'TRX123', ?string $url = self::CHECKOUT): void
    {
        Http::fake([
            '*.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => $url]),
            '*.paystation.com.bd/transaction-status' => fn (Request $r) => Http::response(['status_code' => '200', 'status' => 'success', 'data' => [
                'invoice_number' => $r['invoice_number'], 'trx_status' => $status, 'trx_id' => $trx, 'payment_amount' => (string) $amount, 'payment_method' => 'bKash',
            ]]),
        ]);
    }

    public function test_keys_are_encrypted_hidden_and_kept(): void
    {
        $this->owner();
        $form = ['active' => 1, 'merchant_id' => '104-1', 'password' => 'pay-secret', 'mode' => 'live', 'charge' => 'shop'];
        $this->put('/admin/connections/paystation', ['paystation' => $form])->assertSessionHas('success');

        $this->assertStringNotContainsString('pay-secret', DB::table('connections')->value('secrets'));
        $this->assertStringNotContainsString('pay-secret', ActivityLog::query()->get()->toJson());
        $this->get('/admin/connections')->assertOk()->assertSee('104-1')->assertDontSee('pay-secret')->assertSee('/pay/notify');

        // An empty secret keeps the saved one. A mistake in the form does not bring a key back.
        $this->put('/admin/connections/paystation', ['paystation' => ['password' => ''] + $form]);
        $this->assertSame('pay-secret', app(Connections::class)->get(Service::PayStation, 'password'));
        $this->put('/admin/connections/sms', ['sms' => ['active' => 'x', 'key' => 'typed-secret']])->assertSessionHasErrors('sms.active');
        $this->assertStringNotContainsString('typed-secret', json_encode(session()->all()));

        $this->put('/admin/connections/bdcourier', ['bdcourier' => ['active' => 1, 'key' => '', 'when' => 'button']])->assertSessionHas('error');
        $this->assertFalse(app(Connections::class)->isReady(Service::BdCourier));

        $this->delete('/admin/connections/paystation');
        $this->assertDatabaseMissing('connections', ['service' => 'paystation']);
    }

    public function test_only_people_with_settings_rights_reach_the_keys(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/admin/connections')->assertRedirect('/user/confirm-password');
        $this->actingAs(User::factory()->staff('manager')->create())->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/admin/connections')->assertForbidden();
        $this->put('/admin/connections/paystation', [])->assertForbidden();
    }

    public function test_keys_from_the_admin_switch_on_sms_and_google(): void
    {
        config(['services.sms' => ['driver' => 'sms.net.bd', 'key' => null], 'services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->assertFalse(app(Sms::class)->isReady());

        $this->connect(Service::Sms, ['key' => 'k']);
        $this->connect(Service::Google, ['client_id' => 'my-client', 'client_secret' => 's']);
        $this->assertStringContainsString('client_id=my-client', $this->get('/login/google')->headers->get('Location'));
        $this->assertTrue(app(Sms::class)->isReady());
        $this->assertSame('k', config('services.sms.key'));
    }

    public function test_a_customer_pays_online(): void
    {
        $this->connectPayStation();
        $this->payStationSays('Success');
        $this->checkout()->assertRedirect('/order-received');
        $order = Order::query()->sole();
        $this->assertSame('unpaid', $order->payment_status->value);

        $this->get('/order-received')->assertSee('data-pay-now', false)->assertSee("/pay/{$order->number}");
        $this->get("/pay/{$order->number}")->assertRedirect(self::CHECKOUT);
        $payment = Payment::query()->sole();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'initiate-payment') && $r['payment_amount'] == 560 && $r['invoice_number'] === $payment->invoice);

        // The notification comes, and PayStation repeats it.
        $this->postJson('/pay/notify', ['invoice_number' => $payment->invoice, 'trx_status' => 'Success'])->assertOk();
        $this->postJson('/pay/notify', ['invoice_number' => $payment->invoice])->assertOk();
        $this->get("/pay/return/{$payment->invoice}")->assertRedirect('/order-received')->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(['paid', 560, 'TRX123', 0], [$order->payment_status->value, $order->paid_amount, $order->payment_ref, $order->amountDue()]);
        $this->assertSame(2, $order->events()->count(), 'Placed, then paid once.');
        $this->assertFalse($order->canBeCancelledByCustomer());
        $this->get("/pay/{$order->number}")->assertRedirect('/order-received');
        $this->assertSame(1, Payment::query()->count(), 'A paid order cannot be paid again.');
    }

    public function test_a_forged_or_wrong_payment_does_not_count(): void
    {
        $this->connectPayStation();
        $this->payStationSays('Processing');
        $this->checkout();
        $order = Order::query()->sole();
        $this->get("/pay/{$order->number}");
        $invoice = Payment::query()->sole()->invoice;

        $this->postJson('/pay/notify', ['invoice_number' => $invoice, 'trx_status' => 'Success', 'trx_amount' => 560])->assertConflict();
        $this->get("/pay/return/{$invoice}?status=Success&trx_id=FAKE")->assertSessionHas('error');
        $this->postJson('/pay/notify', ['invoice_number' => 'nothing'])->assertNotFound();
        $this->postJson('/pay/notify', ['invoice_number' => ['x']])->assertNotFound();
        $this->assertSame('unpaid', $order->refresh()->payment_status->value);
    }

    public function test_too_little_money_and_a_used_transaction_are_refused(): void
    {
        $this->connectPayStation();
        $order = $this->placeOrder(variant: ProductVariant::factory()->create(['price' => 500]));
        $order->update(['payment_method' => PaymentMethod::PayStation]);
        $payment = Payment::query()->create(['order_id' => $order->id, 'invoice' => 'A1', 'amount' => 560]);

        $this->payStationSays('Success', amount: 1);
        $this->postJson('/pay/notify', ['invoice_number' => 'A1'])->assertConflict();
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.wrong_amount']);

        Payment::query()->create(['order_id' => $order->id, 'invoice' => 'A0', 'amount' => 560, 'trx_id' => 'TRX123', 'paid_at' => now()]);
        Http::swap(new Factory);
        $this->payStationSays('Success');
        $this->postJson('/pay/notify', ['invoice_number' => 'A1'])->assertConflict();
        $this->assertNull($payment->refresh()->paid_at);
    }

    public function test_strangers_cannot_open_a_payment_and_customers_only_go_to_paystation(): void
    {
        $this->connectPayStation();
        $this->payStationSays('Processing', url: 'https://paystation.com.bd.evil.example/pay');
        $this->checkout();
        $order = Order::query()->sole();
        $this->get("/pay/{$order->number}")->assertRedirect('/order-received')->assertSessionHas('error');

        $this->flushSession();
        $this->get("/pay/{$order->number}")->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/pay/{$order->number}")->assertNotFound();
    }

    public function test_test_mode_is_only_for_staff(): void
    {
        $this->connectPayStation('test');
        $this->checkout()->assertSessionHasErrors('payment_method');
        $this->owner();
        $this->assertContains('paystation', array_column(app(PaymentOptions::class)->all(), 'value'));
    }

    public function test_staff_check_a_customer_with_bd_courier(): void
    {
        $order = $this->placeOrder();
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->get("/admin/orders/{$order->number}")->assertOk()->assertDontSee('Customer check');
        $this->post("/admin/orders/{$order->number}/courier-check")->assertNotFound();

        $this->connect(Service::BdCourier, ['key' => 'courier-secret']);
        Http::fake(['api.bdcourier.com/courier-check' => Http::response(['status' => 'success', 'data' => [
            'pathao' => ['name' => '<b>Pathao</b>', 'total_parcel' => 10, 'success_parcel' => 4, 'cancelled_parcel' => 6],
            'redx' => ['name' => 'Redx', 'total_parcel' => 0, 'success_parcel' => 0, 'cancelled_parcel' => 0],
            'summary' => ['total_parcel' => 10, 'success_parcel' => 4, 'cancelled_parcel' => 6],
        ], 'risk_verdict' => ['level' => 'high', 'reasons' => ['Many parcels sent back']]])]);

        $this->post("/admin/orders/{$order->number}/courier-check")->assertSessionHas('success');
        $this->post("/admin/orders/{$order->number}/courier-check");
        Http::assertSentCount(1); // The second answer comes from our own table.
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer courier-secret') && $r['phone'] === self::PHONE);
        $this->get("/admin/orders/{$order->number}")->assertSee('High risk')->assertSee('4 of 10 parcels')->assertSee('&lt;b&gt;Pathao', false)->assertDontSee('Redx');
        $this->get('/admin/orders')->assertOk()->assertSee('High risk, 40%');
    }

    public function test_new_orders_are_checked_by_themselves_and_never_held_up(): void
    {
        $this->connect(Service::BdCourier, ['key' => 'k', 'when' => 'always']);
        Http::fake(['api.bdcourier.com/*' => Http::response(['status' => 'error'], 401)]);
        $this->checkout(['payment_method' => 'cod'])->assertRedirect('/order-received');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, CourierCheck::query()->count());
        $this->assertStringContainsString('API key', app(Connections::class)->find(Service::BdCourier)->refresh()->problem);
    }

    public function test_facebook_hears_nothing_without_permission(): void
    {
        $variant = ProductVariant::factory()->create();
        $page = '/products/'.$variant->product->slug;
        $this->get($page)->assertDontSee('Facebook cookies');

        $this->connect(Service::Facebook, ['pixel_id' => '1234567890', 'token' => 'fb-secret', 'sale' => 'new']);
        $this->get($page)->assertSee('Facebook cookies')->assertDontSee('fb-pixel');
        $this->from($page)->post('/cookie-choice', ['choice' => 'no'])->assertRedirect($page)->assertCookie('ad_choice', 'no');
        $response = $this->withCookie('ad_choice', 'no')->get($page)->assertDontSee('Facebook cookies')->assertDontSee('fb-pixel');
        $this->assertStringNotContainsString('facebook', $response->headers->get('Content-Security-Policy'));

        $this->checkout(['payment_method' => 'cod'])->assertRedirect('/order-received');
        $this->assertNull(Order::query()->sole()->ad_ids);
        Http::assertNothingSent();
    }

    public function test_facebook_gets_the_same_event_from_browser_and_server(): void
    {
        $this->connect(Service::Facebook, ['pixel_id' => '1234567890', 'token' => 'fb-secret', 'sale' => 'confirmed']);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $variant = ProductVariant::factory()->create(['price' => 500]);
        $this->withCookie('ad_choice', 'yes');

        $response = $this->get('/products/'.$variant->product->slug.'?fbclid=Ad-Click_1')->assertSee('fb-pixel')->assertDontSee('fb-secret');
        $this->assertStringContainsString('https://connect.facebook.net', $response->headers->get('Content-Security-Policy'));
        $this->assertMatchesRegularExpression('/^fb\.1\.\d+\.Ad-Click_1$/', $response->getCookie('_fbc', false)->getValue());
        $ad = $this->withCredentials()->postJson('/cart', ['variant_id' => $variant->id, 'qty' => 2])->assertOk()->json('ad');

        $sent = Http::recorded()->map(fn (array $pair) => $pair[0]);
        $this->assertSame(['ViewContent', 'AddToCart'], $sent->map(fn (Request $r) => $r['data'][0]['event_name'])->all());
        $this->assertSame($ad['id'], $sent[1]['data'][0]['event_id']);
        $this->assertSame(1000, $sent[1]['data'][0]['custom_data']['value']);
        $this->assertStringNotContainsString('fb-secret', $sent[1]->url());

        // Where people type their details, Facebook's script is not on the page.
        $checkout = $this->get('/checkout')->assertOk()->assertDontSee('fb-pixel');
        $this->assertStringNotContainsString('facebook', $checkout->headers->get('Content-Security-Policy'));
    }

    public function test_a_sale_is_reported_once_at_the_chosen_step(): void
    {
        $this->connect(Service::Facebook, ['pixel_id' => '1234567890', 'token' => 't', 'sale' => 'confirmed']);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $this->withCookie('ad_choice', 'yes')->checkout(['payment_method' => 'cod', 'email' => 'Buyer@Example.com']);
        $this->withoutDefer();
        $order = Order::query()->sole();
        $sales = fn () => Http::recorded(fn (Request $r) => $r['data'][0]['event_name'] === 'Purchase');
        $this->assertCount(0, $sales());

        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Confirmed);
        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Packed);
        $this->assertCount(1, $sales());
        $event = $sales()->first()[0]['data'][0];
        $this->assertSame("order-{$order->number}", $event['event_id']);
        $this->assertSame([560, 'BDT'], [$event['custom_data']['value'], $event['custom_data']['currency']]);
        $this->assertSame(hash('sha256', '88'.self::PHONE), $event['user_data']['ph']);
        $this->assertSame(hash('sha256', 'buyer@example.com'), $event['user_data']['em']);
        $this->assertStringNotContainsString(self::PHONE, json_encode($event));
    }

    public function test_the_privacy_page_names_the_services_in_use(): void
    {
        Page::query()->create(['slug' => 'privacy', 'title' => 'Privacy', 'body' => 'Text', 'is_published' => true]);
        $this->get('/page/privacy')->assertOk()->assertDontSee('BD Courier');
        $this->connect(Service::BdCourier, ['key' => 'k']);
        $this->get('/page/privacy')->assertSee('BD Courier')->assertDontSee('PayStation');
    }
}

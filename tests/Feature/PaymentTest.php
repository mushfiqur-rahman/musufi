<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Service;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Connections;
use App\Services\ShopSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every payment company follows the same rules. No test talks to the real ones. */
class PaymentTest extends TestCase
{
    private const KEYS = [
        'sslcommerz' => ['store_id' => 'shop', 'password' => 'top-secret'],
        'paystation' => ['merchant_id' => 'shop', 'password' => 'top-secret'],
        'aamarpay' => ['store_id' => 'shop', 'signature_key' => 'top-secret'],
        'shurjopay' => ['username' => 'shop', 'password' => 'top-secret', 'prefix' => 'TA'],
        'bkash_online' => ['username' => 'shop', 'password' => 'top-secret', 'app_key' => 'app', 'app_secret' => 'top-secret'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    /** @return array<string, array{string}> */
    public static function companies(): array
    {
        return array_map(fn (string $name) => [$name], array_combine($names = array_keys(self::KEYS), $names));
    }

    private function connect(string $name, array $more = []): void
    {
        app(Connections::class)->save(Service::from($name), true, self::KEYS[$name] + $more + ['mode' => 'live']);
    }

    private function checkout(string $method, array $changes = []): TestResponse
    {
        $this->app->forgetScopedInstances(); // A new visit, so not the cart of the page before.

        return $this->withSession(['cart' => [ProductVariant::factory()->create(['price' => 500])->id => 1]])
            ->post('/checkout', $this->addressForm(changes: $changes) + ['payment_method' => $method]);
    }

    /** Answers in the form each company uses. */
    private function companySays(string $name, bool $paid, int $amount = 560, string $host = ''): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $invoice = fn () => Payment::query()->latest('id')->value('invoice');
        $executed = false;
        Http::fake(match ($name) {
            'sslcommerz' => [
                'securepay.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://'.($host ?: 'securepay.sslcommerz.com').'/pay']),
                'securepay.sslcommerz.com/validator/*' => fn () => Http::response(['APIConnect' => 'DONE', 'element' => [
                    ['tran_id' => $invoice(), 'status' => 'FAILED', 'amount' => "{$amount}.00", 'bank_tran_id' => 'X'],
                    ...$paid ? [['tran_id' => $invoice(), 'status' => 'VALID', 'amount' => "{$amount}.00", 'currency_type' => 'BDT', 'bank_tran_id' => 'TRX1', 'card_type' => 'VISA', 'risk_level' => '1']] : [],
                ]]),
            ],
            'paystation' => [
                'api.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'payment_url' => 'https://'.($host ?: 'api.paystation.com.bd').'/pay']),
                'api.paystation.com.bd/transaction-status' => fn () => Http::response(['status_code' => '200', 'data' => ['invoice_number' => $invoice(), 'trx_status' => $paid ? 'Success' : 'Failed', 'trx_id' => 'TRX1', 'payment_amount' => $amount]]),
            ],
            'aamarpay' => [
                'secure.aamarpay.com/jsonpost.php' => Http::response(['result' => 'true', 'payment_url' => 'https://'.($host ?: 'secure.aamarpay.com').'/paynow.php?track=1']),
                'secure.aamarpay.com/api/*' => fn () => Http::response(['mer_txnid' => $invoice(), 'status_code' => $paid ? '2' : '7', 'pg_txnid' => 'TRX1', 'amount' => "{$amount}.00", 'currency_merchant' => 'BDT']),
            ],
            'shurjopay' => [
                'engine.shurjopayment.com/api/get_token' => Http::response(['token' => 'tok', 'store_id' => 1]),
                'engine.shurjopayment.com/api/secret-pay' => Http::response(['checkout_url' => 'https://'.($host ?: 'securepay.shurjopayment.com').'/spay', 'sp_order_id' => 'TA123']),
                'engine.shurjopayment.com/api/verification' => fn () => Http::response([['order_id' => 'TA123', 'customer_order_id' => $invoice(), 'sp_code' => $paid ? '1000' : '1002', 'amount' => $amount, 'currency' => 'BDT', 'method' => 'Bkash']]),
            ],
            'bkash_online' => [
                'tokenized.pay.bka.sh/v2/tokenized-checkout/auth/grant-token' => Http::response(['id_token' => 'tok']),
                'tokenized.pay.bka.sh/v2/tokenized-checkout/payment/create' => Http::response(['paymentId' => 'TR01', 'bkashURL' => 'https://'.($host ?: 'payment.bkash.com').'/?paymentId=TR01']),
                'tokenized.pay.bka.sh/v2/tokenized-checkout/payment/execute' => function () use (&$executed) {
                    $executed = true;

                    return Http::response(['transactionStatus' => 'Completed']);
                },
                'tokenized.pay.bka.sh/v2/tokenized-checkout/query/payment' => function () use (&$executed, $paid, $amount, $invoice) {
                    return Http::response(['paymentId' => 'TR01', 'merchantInvoice' => $invoice(), 'currency' => 'BDT', 'amount' => "{$amount}.00",
                        'verificationStatus' => $paid ? 'Complete' : 'Incomplete', 'transactionStatus' => $executed ? 'Completed' : 'Initiated'] + ($executed ? ['trxId' => 'TRX1'] : []));
                },
            ],
        });
    }

    #[DataProvider('companies')]
    public function test_a_customer_pays_with_every_company(string $name): void
    {
        $this->connect($name, ['title' => 'Card or wallet']);
        $this->companySays($name, paid: false);
        $this->checkout($name)->assertRedirect('/order-received')->assertSessionHas('pay_now', true);
        $order = Order::query()->sole();
        $this->assertSame([$name, 'Card or wallet'], [$order->payment_method->value, $order->paymentLabel()]);

        $this->assertStringStartsWith('https://', $url = $this->get("/pay/{$order->number}")->headers->get('Location'));
        $this->assertStringNotContainsString(parse_url(url('/'), PHP_URL_HOST), $url);
        $invoice = Payment::query()->sole()->invoice;
        $this->assertLessThanOrEqual(30, strlen($invoice));

        // The browser says it is paid, the company does not.
        $this->get("/pay/return/{$invoice}?status=success&val_id=1")->assertSessionHas('error');
        $this->assertSame('unpaid', $order->refresh()->payment_status->value);

        // Too little money does not count either.
        $this->companySays($name, paid: true, amount: 10);
        $this->get("/pay/return/{$invoice}")->assertSessionHas('error');
        $this->assertSame('unpaid', $order->refresh()->payment_status->value);

        $this->companySays($name, paid: true);
        $this->get("/pay/return/{$invoice}")->assertRedirect('/order-received')->assertSessionHas('success');
        $this->assertSame(['paid', 560], [$order->refresh()->payment_status->value, $order->paid_amount]);
    }

    #[DataProvider('companies')]
    public function test_customers_are_only_sent_to_the_company(string $name): void
    {
        $this->connect($name);
        $this->companySays($name, paid: false, host: 'bkash.com.evil.example');
        $this->checkout($name);
        $this->get('/pay/'.Order::query()->sole()->number)->assertRedirect('/order-received')->assertSessionHas('error');
        $this->assertNotNull(app(Connections::class)->find(Service::from($name))->refresh()->problem);
    }

    #[DataProvider('companies')]
    public function test_a_network_error_does_not_write_a_key_in_the_log(string $name): void
    {
        $this->connect($name);
        $order = $this->placeOrder();
        $order->update(['payment_method' => PaymentMethod::from($name)]);
        $payment = Payment::query()->create(['order_id' => $order->id, 'gateway' => $name, 'invoice' => 'A1', 'gateway_ref' => 'R1', 'amount' => 560]);
        Http::fake(fn (Request $r) => throw new ConnectionException('cURL error 28 for '.$r->url().'?key=top-secret'));

        try {
            $payment->company()->paid($payment);
            $this->fail('The error was hidden.');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('top-secret', (string) $e);
        }
    }

    public function test_notifications_find_the_payment_by_any_name(): void
    {
        $this->connect('sslcommerz');
        $order = $this->placeOrder(variant: ProductVariant::factory()->create(['price' => 500]));
        $order->update(['payment_method' => PaymentMethod::SslCommerz]);
        Payment::query()->create(['order_id' => $order->id, 'gateway' => 'sslcommerz', 'invoice' => 'A1', 'amount' => 560]);
        $this->companySays('sslcommerz', paid: true);

        $this->post('/pay/notify', ['tran_id' => 'A1', 'status' => 'VALID'])->assertOk();
        $this->assertSame('paid', $order->refresh()->payment_status->value);
        $this->assertStringContainsString('risky', $order->events()->get()->last()->note);
    }

    public function test_a_form_post_from_the_company_keeps_the_customer_signed_in(): void
    {
        $response = $this->post('/pay/return/A1', ['status' => 'VALID'])->assertStatus(303)->assertRedirect('/pay/return/A1');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_bkash_takes_no_money_for_a_cancelled_order(): void
    {
        $this->connect('bkash_online');
        $order = $this->placeOrder();
        $order->update(['payment_method' => PaymentMethod::BkashOnline, 'status' => 'cancelled']);
        $payment = Payment::query()->create(['order_id' => $order->id, 'gateway' => 'bkash_online', 'invoice' => 'A1', 'gateway_ref' => 'TR01', 'amount' => 560]);
        $this->companySays('bkash_online', paid: true);

        $this->assertNull($payment->company()->paid($payment));
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), 'execute'));
    }

    public function test_the_owner_adds_a_payment_method_by_hand(): void
    {
        $this->actingAs(User::factory()->staff()->create())->withSession(['auth.password_confirmed_at' => time()]);
        $form = ['name' => 'Bank transfer', 'number' => '1234-5678', 'details' => 'Example Bank, Satkhira', 'is_active' => 1, 'sort' => 0];
        $this->post('/admin/payment-accounts', $form)->assertRedirect('/admin/payment-accounts');
        $account = PaymentAccount::query()->sole();
        $this->get('/admin/payment-accounts')->assertOk()->assertSee('Bank transfer')->assertSee('SSLCommerz');
        $this->get("/admin/payment-accounts/{$account->id}/edit")->assertOk();
        $this->post('/logout');

        $this->get('/faq')->assertSee('Bank transfer');
        $this->checkout("account-{$account->id}")->assertSessionHasErrors('payment_ref');
        $this->app->forgetScopedInstances();
        $this->withSession(['cart' => [ProductVariant::factory()->create()->id => 1]])->get('/checkout')->assertSee('1234-5678')->assertSee('Example Bank');
        $this->checkout("account-{$account->id}", ['payment_ref' => 'ABC12345'])->assertRedirect('/order-received');
        $order = Order::query()->sole();
        $account->delete();
        $this->assertSame(['Bank transfer', 'ABC12345'], [$order->paymentLabel(), $order->payment_ref]);

        $this->checkout("account-{$account->id}", ['payment_ref' => 'ABC12345'])->assertSessionHasErrors('payment_method');
    }

    public function test_the_last_way_to_pay_cannot_be_removed(): void
    {
        $this->actingAs(User::factory()->staff()->create())->withSession(['auth.password_confirmed_at' => time()]);
        $account = PaymentAccount::query()->create(['name' => 'Rocket', 'number' => '01700000000']);
        app(ShopSettings::class)->save(['payment' => ['cod' => false, 'bkash_number' => '', 'nagad_number' => '']]);

        $this->delete("/admin/payment-accounts/{$account->id}")->assertSessionHasErrors('is_active');
        $this->assertModelExists($account);
    }
}

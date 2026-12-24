<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BlockedPhone;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NewOrder;
use App\Notifications\OrderReceived;
use App\Services\ShopSettings;
use App\Support\Visitor;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Order limits, order emails, roles and the activity log. */
class ProtectionTest extends TestCase
{
    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->variant = ProductVariant::factory()->create(['stock' => null, 'price' => 500]);
    }

    private function order(string $phone, string $ip = '103.10.20.30', array $changes = []): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withSession(['cart' => [$this->variant->id => 1]])
            ->from('/checkout')->post('/checkout', $this->addressForm(changes: ['phone' => $phone] + $changes) + ['payment_method' => 'cod']);
    }

    private function asOwner(): User
    {
        $owner = User::factory()->staff()->create();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        return $owner;
    }

    public function test_one_ip_address_can_place_three_orders_a_day(): void
    {
        foreach (['01711111111', '01711111112', '01711111113'] as $phone) {
            $this->order($phone)->assertRedirect('/order-received');
        }
        Order::query()->first()->update(['status' => 'cancelled']);
        $this->order('01711111114')->assertSessionHasErrors('phone');
        $this->assertSame(3, Order::query()->count());
        $this->assertSame(['reason' => 'ip_limit'], ActivityLog::query()->where('action', 'order.refused')->sole()->details);

        $this->order('01711111114', '103.10.20.31')->assertRedirect('/order-received');
        $this->travel(25)->hours();
        $this->order('01711111115')->assertRedirect('/order-received');
    }

    public function test_the_owner_changes_the_limits_in_settings(): void
    {
        $settings = config('shop.defaults');
        $settings['fraud'] = ['ip_orders' => 1, 'phone_orders' => ''];
        $settings['payment']['cod'] = 1;
        $settings['announcement'] = ['active' => 0, 'text' => ''];
        $this->asOwner();
        $this->put('/admin/settings', array_diff_key($settings, ['fraud' => 1]))->assertSessionHasErrors('fraud.ip_orders');
        $this->put('/admin/settings', ['fraud' => ['ip_orders' => 0, 'phone_orders' => 1]] + $settings)->assertSessionHasErrors('fraud.ip_orders');
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $this->assertSame(['ip_orders' => 1, 'phone_orders' => null], app(ShopSettings::class)->get('fraud'));

        $this->order('01711111111');
        $this->order('01711111112')->assertSessionHasErrors('phone');
        foreach (range(1, 4) as $i) {
            $this->order('01711111111', "103.10.20.4{$i}")->assertRedirect('/order-received');
        }
    }

    public function test_blocked_numbers_and_orders_by_staff(): void
    {
        BlockedPhone::query()->create(['phone' => '01811111111']);
        $this->order('01811111111')->assertSessionHasErrors('phone');
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.refused', 'subject' => '01811111111', 'actor' => 'guest']);

        foreach (range(1, 3) as $i) {
            $this->order('01711111111');
        }
        $this->asOwner();
        $this->post('/admin/orders', $this->addressForm(changes: ['phone' => '01711111111']) + [
            'source' => 'phone', 'payment_method' => 'cod', 'items' => [['variant_id' => $this->variant->id, 'qty' => 1]],
        ])->assertSessionHasNoErrors();
        $this->assertNull(Order::query()->latest('id')->first()->ip, 'The staff member\'s own address says nothing about the customer.');
    }

    public function test_an_ipv6_customer_cannot_switch_addresses(): void
    {
        $this->assertSame(Visitor::network('2001:db8:1:2::1'), Visitor::network('2001:db8:1:2:ffff::9'));
        $this->assertNotSame(Visitor::network('2001:db8:1:2::1'), Visitor::network('2001:db8:1:3::1'));
        $this->assertNull(Visitor::network('nonsense'));
        $this->withHeader('User-Agent', "Bad \xB1\x31 ".str_repeat('x', 400))->order('01711111111', '2001:db8:1:2::1')->assertRedirect('/order-received');
        $this->assertSame('2001:db8:1:2::', Order::query()->sole()->ip_network);
    }

    public function test_a_forwarded_address_is_ignored_unless_the_proxy_is_trusted(): void
    {
        $this->withHeader('X-Forwarded-For', '1.2.3.4')->order('01711111111');
        $this->assertSame('103.10.20.30', Order::query()->sole()->ip);
    }

    public function test_the_customer_and_the_shop_get_an_email(): void
    {
        Notification::fake();
        app(ShopSettings::class)->save(['contact' => ['email' => 'shop@example.com'] + config('shop.defaults.contact')]);

        $this->order('01711111111', changes: ['email' => 'not an email'])->assertSessionHasErrors('email');
        $this->order('01711111111', changes: ['email' => 'rahim@example.com', 'name' => 'See [this](https://evil.example)']);
        $order = Order::query()->sole();
        $this->assertSame('rahim@example.com', $order->email);

        Notification::assertSentOnDemand(OrderReceived::class, function (OrderReceived $n, array $channels, AnonymousNotifiable $to) use ($order) {
            $html = (string) $n->toMail($to)->render();
            $this->assertStringContainsString($order->number, $html);
            $this->assertStringNotContainsString('evil', $html, 'Text from the form is never sent to someone else\'s inbox.');

            return $to->routes['mail'] === 'rahim@example.com';
        });
        Notification::assertSentOnDemand(NewOrder::class, function (NewOrder $n, array $channels, AnonymousNotifiable $to) {
            $this->assertStringNotContainsString('href="https://evil', (string) $n->toMail($to)->render());

            return $to->routes['mail'] === 'shop@example.com';
        });

        $this->order('01711111112', '103.10.20.31');
        Notification::assertSentOnDemandTimes(OrderReceived::class, 1);
    }

    public function test_a_broken_mail_server_does_not_stop_orders(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        $this->order('01711111111', changes: ['email' => 'rahim@example.com'])->assertRedirect('/order-received');
        $this->assertSame(1, Order::query()->count());

        $this->asOwner();
        $this->post('/admin/settings/test-email')->assertSessionHas('error');
        Mail::fake();
        $this->post('/admin/settings/test-email')->assertSessionHas('success');
        config(['mail.default' => 'log']);
        $this->post('/admin/settings/test-email')->assertSessionHas('error');
    }

    public function test_the_owner_makes_changes_and_deletes_roles(): void
    {
        $this->asOwner();
        $this->post('/admin/roles', ['name' => 'Packer', 'permissions' => ['orders.manage']])->assertSessionHasNoErrors();
        $role = Role::query()->where('name', 'Packer')->sole();
        $this->assertEqualsCanonicalizing(['orders.manage', 'orders.view'], $role->permissions, 'Changing orders needs seeing them.');
        $this->get('/admin/roles')->assertOk()->assertSee('Packer');
        $this->get("/admin/roles/{$role->id}/edit")->assertOk();
        $this->get('/admin/roles/create')->assertOk();

        $packer = User::factory()->staff($role->slug)->create();
        $this->delete("/admin/roles/{$role->id}")->assertSessionHas('error');
        $this->assertModelExists($role);

        $this->actingAs($packer)->get('/admin/orders')->assertOk();
        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();

        $this->asOwner();
        $this->put("/admin/roles/{$role->id}", ['name' => 'Stock keeper', 'permissions' => ['products.view']])->assertSessionHasNoErrors();
        $this->actingAs($packer->fresh())->get('/admin/orders')->assertForbidden();
        $this->get('/admin/products')->assertOk();

        $this->asOwner();
        $this->put("/admin/staff/{$packer->id}", ['role' => 'manager']);
        $this->delete("/admin/roles/{$role->id}")->assertSessionHas('success');
        $this->assertModelMissing($role);
    }

    public function test_a_role_can_never_hand_out_the_keys(): void
    {
        $this->asOwner();
        $owner = Role::query()->where('slug', Role::OWNER)->sole();
        $this->put("/admin/roles/{$owner->id}", ['name' => 'Nobody'])->assertForbidden();
        $this->delete("/admin/roles/{$owner->id}")->assertForbidden();
        $this->post('/admin/roles', ['name' => 'Boss', 'permissions' => ['staff.manage']])->assertSessionHasErrors('permissions.0');
        $this->put('/admin/staff/'.User::factory()->staff('manager')->create()->id, ['role' => 'made_up'])->assertSessionHasErrors('role');

        // Even if it got into the database some other way.
        Role::query()->where('slug', 'manager')->sole()->forceFill(['permissions' => ['staff.manage']])->save();
        $this->actingAs(User::factory()->staff('manager')->create())->get('/admin/staff')->assertForbidden();
    }

    public function test_customer_activity_is_recorded_and_shown(): void
    {
        $user = User::factory()->create(['email' => 'karim@example.com', 'name' => 'Karim Mia']);
        $this->post('/login', ['email' => 'karim@example.com', 'password' => 'wrong-secret']);
        $this->post('/login', ['email' => 'my-secret-password', 'password' => 'x']);
        $this->post('/login', ['email' => 'karim@example.com', 'password' => 'password']);
        $this->order('01711111111');
        $order = $user->orders()->sole();
        $this->post("/account/orders/{$order->number}/cancel");
        $this->put('/user/profile-information', ['name' => 'Karim', 'email' => $user->email, 'phone' => $user->phone]);
        $this->post('/logout');

        $done = ActivityLog::query()->where('user_id', $user->id)->orderBy('id')->pluck('action')->all();
        $this->assertSame(['account.sign_in_failed', 'account.sign_in', 'order.place', 'order.cancel', 'account.profile_change', 'account.sign_out'], $done);
        $this->assertSame(0, ActivityLog::query()->where('actor', 'staff')->count());
        $this->assertStringNotContainsString('secret', ActivityLog::query()->get()->toJson(), 'What was typed in a failed sign-in is not kept.');

        $this->asOwner();
        $this->get('/admin/activity?actor=customer')->assertOk()->assertSee('Order place');
        $this->get('/admin/activity?actor=staff')->assertOk()->assertDontSee('Order place');
        $this->get('/admin/activity?q=karim&day='.now()->toDateString())->assertOk()->assertSee('Account sign in');
        $this->get("/admin/customers/{$user->id}")->assertOk()->assertSee('Account profile change');
        $this->get("/admin/orders/{$order->number}")->assertOk()->assertSee('103.10.20.30');
        $this->get('/admin/orders?q=103.10.20.30')->assertOk()->assertSee($order->number);
    }

    public function test_old_activity_is_removed(): void
    {
        ActivityLog::record('old');
        $this->travel(366)->days();
        ActivityLog::record('new');
        $this->artisan('model:prune', ['--model' => [ActivityLog::class]])->assertSuccessful();
        $this->assertSame(['new'], ActivityLog::query()->pluck('action')->all());
    }
}

<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    public function test_every_admin_route_is_protected(): void
    {
        $routes = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'admin'));
        $this->assertGreaterThan(40, $routes->count());

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $route->uri());
            $this->assertContains('staff', $middleware, $route->uri());
            $this->assertNotEmpty(preg_grep('/^can:/', $middleware), $route->uri().' has no permission.');
        }
    }

    public function test_guests_and_customers_are_kept_out(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
        $this->get('/admin/orders')->assertNotFound();
    }

    public function test_staff_must_turn_on_two_step_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::OWNER])->save();
        $this->actingAs($user)->get('/admin')->assertRedirect('/account/security');
    }

    public function test_staff_need_the_second_step_to_sign_in(): void
    {
        $user = User::factory()->staff()->create(['two_factor_recovery_codes' => encrypt(json_encode(['good-code']))]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk();
        $this->post('/two-factor-challenge', ['recovery_code' => 'wrong-code']);
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['recovery_code' => 'good-code'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_each_role_only_opens_its_own_pages(): void
    {
        $pages = ['/admin', '/admin/orders', '/admin/products', '/admin/coupons', '/admin/banners', '/admin/reports', '/admin/settings', '/admin/connections', '/admin/payment-accounts', '/admin/staff', '/admin/roles', '/admin/activity'];
        $allowed = [
            [Role::OWNER, $pages],
            ['manager', array_diff($pages, ['/admin/settings', '/admin/connections', '/admin/payment-accounts', '/admin/staff', '/admin/roles'])],
            ['order_staff', ['/admin', '/admin/orders', '/admin/products']],
            ['content_editor', ['/admin', '/admin/products', '/admin/banners']],
        ];
        foreach ($allowed as [$role, $open]) {
            $this->actingAs(User::factory()->staff($role)->create())->withSession(['auth.password_confirmed_at' => time()]);
            foreach ($pages as $page) {
                $this->get($page)->assertStatus(in_array($page, $open, true) ? 200 : 403);
            }
        }
    }

    public function test_order_staff_cannot_change_prices(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->put('/admin/products/'.$variant->product->slug, [])->assertForbidden();
        $this->put("/admin/inventory/{$variant->id}", ['stock' => 1, 'low_stock' => 1])->assertForbidden();
    }

    public function test_staff_pages_ask_for_the_password_again(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/admin/staff')->assertRedirect('/user/confirm-password');
    }

    public function test_owner_adds_changes_and_removes_staff(): void
    {
        $owner = User::factory()->staff()->create();
        $customer = User::factory()->create(['email' => 'staff@example.com']);
        $oldPassword = $customer->password;
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post('/admin/staff', ['name' => 'Staff', 'email' => 'staff@example.com', 'role' => 'order_staff'])->assertSessionHas('invite_link');
        $this->get('/admin/staff')->assertSee('reset-password');
        $this->get('/admin/staff')->assertDontSee('reset-password');
        $customer->refresh();
        $this->assertSame('order_staff', $customer->role);
        $this->assertNotSame($oldPassword, $customer->password, 'Whoever registered the address before loses access.');

        $this->put("/admin/staff/{$customer->id}", ['role' => 'manager']);
        $this->assertSame('manager', $customer->refresh()->role);
        $this->put("/admin/staff/{$owner->id}", ['role' => 'manager'])->assertForbidden();
        $this->delete("/admin/staff/{$customer->id}");
        $this->assertNull($customer->refresh()->role);
    }

    public function test_the_first_owner_is_made_on_the_server(): void
    {
        $this->artisan('shop:owner', ['email' => 'Owner@Example.com', '--name' => 'Boss'])->expectsOutputToContain('/reset-password/')->assertSuccessful();
        $this->assertSame(Role::OWNER, User::query()->where('email', 'owner@example.com')->sole()->role);
        $this->assertSame('owner@example.com', app(ShopSettings::class)->get('contact.email'), 'The first owner gets the order alerts.');

        $this->artisan('shop:owner', ['email' => 'second@example.com'])->assertSuccessful();
        $this->assertSame('owner@example.com', app(ShopSettings::class)->get('contact.email'), 'An address that is already set stays.');
    }
}

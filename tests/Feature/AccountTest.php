<?php

namespace Tests\Feature;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_anyone_can_sign_up_but_never_as_staff(): void
    {
        $this->post('/register', [
            'name' => 'Karim', 'email' => 'karim@example.com', 'phone' => '01812345678',
            'password' => 'honey12345', 'password_confirmation' => 'honey12345',
            'role' => 'owner', 'blocked_at' => null, 'is_admin' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect('/account');

        $user = User::query()->sole();
        $this->assertNull($user->role);
        $this->assertTrue(Hash::check('honey12345', $user->password));
        $this->get('/admin')->assertNotFound();
    }

    public function test_every_account_page_opens(): void
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create();
        $order = $this->placeOrder($user, variant: $variant);
        $address = $user->addresses()->create($this->addressForm() + ['label' => 'Home']);
        $user->wishlist()->attach($variant->product_id);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        foreach (['', '/orders', "/orders/{$order->number}", "/orders/{$order->number}/invoice", '/addresses', '/addresses/create', "/addresses/{$address->id}/edit", '/wishlist', '/profile', '/security'] as $url) {
            $this->get("/account{$url}")->assertOk();
        }
        $this->app->forgetScopedInstances(); // A real request starts with a fresh cart.
        $this->withSession(['cart' => [$variant->id => 1]])->get('/checkout')->assertOk()->assertSee($address->line);
    }

    public function test_customers_cannot_reach_each_others_data(): void
    {
        $owner = User::factory()->create();
        $order = $this->placeOrder($owner);
        $address = $owner->addresses()->create($this->addressForm() + ['label' => 'Home']);
        $this->actingAs(User::factory()->create());

        $this->get("/account/orders/{$order->number}")->assertNotFound();
        $this->get("/account/orders/{$order->number}/invoice")->assertNotFound();
        foreach (['cancel', 'reorder', 'return'] as $action) {
            $this->post("/account/orders/{$order->number}/{$action}", ['reason' => 'damaged', 'details' => 'It was all broken.'])->assertNotFound();
        }
        $this->get("/account/addresses/{$address->id}/edit")->assertNotFound();
        $this->put("/account/addresses/{$address->id}", $this->addressForm() + ['label' => 'Mine'])->assertNotFound();
        $this->delete("/account/addresses/{$address->id}")->assertNotFound();
        $this->assertSame(OrderStatus::New, $order->refresh()->status);
        $this->assertSame(1, Address::query()->count());
    }

    public function test_an_order_can_be_cancelled_until_it_is_confirmed(): void
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock' => 10]);
        $order = $this->placeOrder($user, 3, $variant);
        $this->actingAs($user);

        $this->post("/account/orders/{$order->number}/cancel")->assertSessionHas('success');
        $this->assertSame(10, $variant->refresh()->stock);
        $this->post("/account/orders/{$order->number}/cancel")->assertNotFound();
        $this->assertSame(10, $variant->refresh()->stock, 'Stock is only given back once.');

        $confirmed = $this->placeOrder($user, 1, $variant);
        app(ChangeOrderStatus::class)->handle($confirmed, OrderStatus::Confirmed);
        $this->post("/account/orders/{$confirmed->number}/cancel")->assertNotFound();
    }

    public function test_reviews_and_returns_need_a_delivered_order(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder($user);
        $slug = $order->items->first()->product->slug;
        $review = ['rating' => 5, 'body' => 'Very good honey', 'status' => 'approved'];
        $return = ['reason' => 'damaged', 'details' => 'The jar was broken.'];
        $this->actingAs($user);

        $this->post("/account/reviews/{$slug}", $review)->assertNotFound();
        $this->post("/account/orders/{$order->number}/return", $return)->assertNotFound();

        foreach ([OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::OnTheWay, OrderStatus::Delivered] as $step) {
            app(ChangeOrderStatus::class)->handle($order, $step);
        }
        $this->get("/account/orders/{$order->number}")->assertOk();
        $this->post("/account/reviews/{$slug}", $review)->assertSessionHas('success');
        $this->post("/account/reviews/{$slug}", $review)->assertNotFound();
        $this->assertSame('pending', Review::query()->sole()->refresh()->status->value, 'Staff approve reviews first.');
        $this->get("/products/{$slug}")->assertOk()->assertDontSee('Very good honey');

        $this->post("/account/orders/{$order->number}/return", $return)->assertSessionHas('success');
        $this->post("/account/orders/{$order->number}/return", $return)->assertNotFound();
    }

    public function test_reorder_fills_the_cart(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 2);
        $this->actingAs($user)->post("/account/orders/{$order->number}/reorder")->assertRedirect('/cart');
        $this->assertSame([2], array_values(session('cart')));
    }

    public function test_blocked_accounts_are_signed_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account')->assertOk();
        $user->forceFill(['blocked_at' => now()])->save();
        $this->get('/account')->assertRedirect();
        $this->assertGuest();

        // Signing in again gets them no further than the next page.
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/account')->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_login_is_limited_and_never_says_which_part_was_wrong(): void
    {
        $user = User::factory()->create();
        $wrong = $this->postJson('/login', ['email' => $user->email, 'password' => 'nope'])->assertStatus(422)->json('errors.email');
        $unknown = $this->postJson('/login', ['email' => 'nobody@example.com', 'password' => 'nope'])->assertStatus(422)->json('errors.email');
        $this->assertSame($wrong, $unknown);

        foreach (range(1, 10) as $i) {
            $response = $this->post('/login', ['email' => $user->email, 'password' => 'nope']);
        }
        $response->assertStatus(429);
    }

    public function test_email_change_needs_the_password(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $form = ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => self::PHONE];
        $this->actingAs($user)->from('/account/profile')->put('/user/profile-information', $form);
        $this->assertSame('old@example.com', $user->refresh()->email);
        $this->get('/account/profile')->assertOk();
        $this->put('/user/profile-information', $form + ['current_password' => 'password']);
        $this->assertSame('new@example.com', $user->refresh()->email);
    }
}

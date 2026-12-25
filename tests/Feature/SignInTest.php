<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as SentRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

/** Signing in with a mobile code, with Google, and with a phone number and password. */
class SignInTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms' => ['driver' => 'sms.net.bd', 'key' => 'test-key'], 'services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        Http::preventStrayRequests();
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0, 'msg' => 'ok'])]);
    }

    public function test_a_password_link_works_for_five_minutes_only(): void
    {
        $user = User::factory()->create();
        $choose = fn (string $token) => $this->from('/forgot-password')->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'NewSweets2026', 'password_confirmation' => 'NewSweets2026']);

        $token = Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()
            ->assertSee('data-show-password="password"', false)->assertSee('data-show-password="password_confirmation"', false);
        $this->travel(301)->seconds();
        $choose($token)->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('NewSweets2026', $user->refresh()->password));

        $token = Password::createToken($user);
        $this->travel(290)->seconds();
        $choose($token)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewSweets2026', $user->refresh()->password));
    }

    /** Asks for a code and reads it from the message that would have been sent. */
    private function askForCode(string $phone = self::PHONE): string
    {
        $this->from('/login')->post('/login/code', ['phone' => $phone])->assertRedirect('/login/code');
        [$sent] = Http::recorded()->last();
        preg_match('/^\d{6}/', $sent['msg'], $code);

        return $code[0];
    }

    private function google(string $email, string $id = 'g-1', bool $verified = true): void
    {
        $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'name' => 'Karim Mia', 'email' => $email]);
        Socialite::fake('google', $user);
    }

    public function test_a_new_number_gets_an_account_and_can_come_back(): void
    {
        $code = $this->askForCode('+880 1712-345678');
        Http::assertSent(fn (SentRequest $r) => $r['to'] === '88'.self::PHONE && $r['api_key'] === 'test-key');
        $this->get('/login/code')->assertOk()->assertSee(self::PHONE);
        $this->post('/login/code/check', ['code' => $code])->assertRedirect('/login/name');
        $this->assertGuest();
        $this->get('/login/name')->assertOk();
        $this->post('/login/name', ['name' => 'Karim', 'role' => 'owner'])->assertRedirect('/account');

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame([self::PHONE, null, null, null], [$user->verified_phone, $user->email, $user->password, $user->role]);
        foreach (['/account', '/account/profile', '/account/security'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/logout');
        $this->travel(2)->minutes();
        $this->post('/login/code/check', ['code' => $this->askForCode(), 'remember' => 1])->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::query()->count());
        $this->assertStringNotContainsString($code, ActivityLog::query()->get()->toJson());
    }

    public function test_a_code_stops_after_five_wrong_tries_and_after_five_minutes(): void
    {
        $code = $this->askForCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        foreach (range(1, 5) as $i) {
            $this->post('/login/code/check', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/login/code/check', ['code' => $code])->assertRedirect('/login');

        $this->travel(2)->minutes();
        $code = $this->askForCode();
        $this->travel(6)->minutes();
        $this->post('/login/code/check', ['code' => $code])->assertRedirect('/login');
        $this->get('/login/name')->assertRedirect('/login');
        $this->assertSame(0, User::query()->count());
    }

    public function test_a_code_works_once_and_only_in_the_browser_that_asked(): void
    {
        $code = $this->askForCode();
        $session = session()->all();
        $this->flushSession();
        $this->post('/login/code/check', ['code' => $code])->assertRedirect('/login');
        $this->withSession($session)->post('/login/code/check', ['code' => $code])->assertRedirect('/login/name');
        $this->post('/login/code/check', ['code' => $code])->assertRedirect('/login');
    }

    public function test_sending_codes_is_limited(): void
    {
        app(ShopSettings::class)->save(['signin' => ['codes_per_phone' => 2, 'codes_per_day' => 3]]);
        $this->post('/login/code', ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->askForCode();
        $this->post('/login/code', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
        $this->travel(2)->minutes();
        $this->askForCode();
        $this->travel(2)->minutes();
        $this->post('/login/code', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
        $this->askForCode('01812345678');
        $this->post('/login/code', ['phone' => '01912345678'])->assertSessionHasErrors('phone');
        Http::assertSentCount(3);
    }

    public function test_a_number_someone_only_typed_does_not_open_their_account(): void
    {
        $other = User::factory()->create(['phone' => self::PHONE]);
        $this->post('/login/code/check', ['code' => $this->askForCode()])->assertRedirect('/login/name');
        $this->assertGuest();

        // The real owner of the account links the number with one password sign-in.
        $this->post('/login', ['email' => $other->email, 'password' => 'password'])->assertRedirect('/account');
        $this->assertSame(self::PHONE, $other->refresh()->verified_phone);

        // After a change of number, the old one stops working.
        $this->put('/user/profile-information', ['name' => 'Rahim', 'email' => $other->email, 'phone' => '01812345678'])->assertSessionHasNoErrors();
        $this->assertNull($other->refresh()->verified_phone);
    }

    public function test_staff_and_two_step_login_are_not_skipped(): void
    {
        $staff = User::factory()->staff()->create();
        $staff->forceFill(['verified_phone' => self::PHONE, 'google_id' => 'g-1'])->save();
        $this->post('/login/code/check', ['code' => $this->askForCode()])->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest();
        $this->google($staff->email);
        $this->get('/login/google/callback?code=x')->assertRedirect('/login');
        $this->assertGuest();

        $staff->forceFill(['role' => null])->save();
        $this->get('/login/google/callback?code=x')->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_google_makes_an_account_only_for_a_confirmed_email(): void
    {
        $this->google('karim@example.com', verified: false);
        $this->get('/login/google/callback?code=x')->assertRedirect('/login')->assertSessionHas('error');
        $this->assertSame(0, User::query()->count());

        $this->google('Karim@example.com');
        $this->get('/login/google/callback?code=x')->assertRedirect('/account');
        $user = User::query()->sole();
        $this->assertSame(['karim@example.com', 'g-1'], [$user->email, $user->google_id]);
        $this->assertNotNull($user->email_verified_at);
        $this->post('/logout');
        $this->get('/login/google/callback?code=x')->assertRedirect('/account');
        $this->assertSame(1, User::query()->count());
        $this->post('/logout');
        $this->get('/login/google/callback?error=access_denied')->assertSessionHas('error');
    }

    public function test_google_does_not_open_an_account_whose_email_was_never_confirmed(): void
    {
        $user = User::factory()->create(['email' => 'karim@example.com']);
        $this->google('karim@example.com');
        $this->get('/login/google/callback?code=x')->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($user->refresh()->google_id);

        $this->post('/login', ['email' => 'karim@example.com', 'password' => 'password']);
        $this->assertSame('g-1', $user->refresh()->google_id);
        $this->post('/logout');
        $this->get('/login/google/callback?code=x')->assertRedirect('/account');
    }

    public function test_phone_number_and_password(): void
    {
        $user = User::factory()->create(['phone' => self::PHONE]);
        User::factory()->create(['phone' => self::PHONE, 'password' => 'another-one1']);
        $this->post('/login', ['email' => '+88 01712-345678', 'password' => 'password'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Writing the number differently does not give more tries.
        foreach (['01712345678', '+8801712345678', '01712-345678', '০১৭১২৩৪৫৬৭৮', '8801712345678'] as $typed) {
            $this->post('/login', ['email' => $typed, 'password' => 'nope']);
        }
        $this->post('/login', ['email' => '01712 345678', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_an_account_without_a_password(): void
    {
        $user = User::query()->forceCreate(['name' => 'Karim', 'phone' => self::PHONE, 'verified_phone' => self::PHONE])->refresh();
        foreach (['', 'password'] as $password) {
            $this->post('/login', ['email' => self::PHONE, 'password' => $password]);
            $this->assertGuest();
        }
        $this->actingAs($user);
        $this->put('/user/profile-information', ['name' => 'Karim', 'email' => '', 'phone' => '01812345678'])->assertSessionHasErrorsIn('updateProfileInformation', 'phone');
        $this->put('/user/profile-information', ['name' => 'Karim M', 'email' => '', 'phone' => self::PHONE])->assertSessionHasNoErrors();
        $this->assertSame(['Karim M', null, self::PHONE], [$user->refresh()->name, $user->email, $user->verified_phone]);

        $new = ['password' => 'honey12345', 'password_confirmation' => 'honey12345'];
        $this->put('/user/password', $new)->assertSessionHasNoErrors();
        $this->put('/user/password', $new)->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->post('/logout');
        $this->post('/login', ['email' => self::PHONE, 'password' => 'honey12345'])->assertRedirect('/account');
    }

    public function test_the_page_only_offers_what_is_set_up(): void
    {
        $this->get('/login')->assertOk()->assertSee('Send code')->assertSee('/login/google');
        config(['services.sms.key' => null, 'services.google.client_id' => null]);
        $this->get('/login')->assertOk()->assertDontSee('Send code')->assertDontSee('/login/google');
        $this->post('/login/code', ['phone' => self::PHONE])->assertNotFound();
        $this->get('/login/google')->assertRedirect('/login');

        config(['services.sms.driver' => 'log']);
        $this->app['env'] = 'production';
        $this->get('/login')->assertDontSee('Send code');
    }

    public function test_a_failed_message_is_reported_to_the_customer(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['error' => 405, 'msg' => 'no'])]);
        $this->post('/login/code', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
        $this->get('/login/code')->assertRedirect('/login');
    }
}

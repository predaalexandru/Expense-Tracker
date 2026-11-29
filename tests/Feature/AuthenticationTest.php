<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authentication_pages_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Autentificare');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Creează cont');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Recuperare parolă');

        $this->get(route('password.reset', ['token' => 'sample-token']).'?email=alex%40example.test')
            ->assertOk()
            ->assertSee('Alege o parolă nouă');
    }

    public function test_registration_creates_an_account_and_sends_email_verification(): void
    {
        $this->fakePasswordBreachCheck();
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
            'terms' => '1',
        ]);

        $user = User::where('email', 'alex@example.test')->firstOrFail();

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('Secure-Password-123!', $user->password));
        $this->assertNotNull($user->terms_accepted_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_requires_terms_acceptance(): void
    {
        $this->fakePasswordBreachCheck();

        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
        ]);

        $response->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_missing_required_fields(): void
    {
        $response = $this->post(route('register.store'), [
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_invalid_email_address(): void
    {
        $this->fakePasswordBreachCheck();

        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'not-an-email',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_duplicate_email_address(): void
    {
        $this->fakePasswordBreachCheck();
        User::factory()->create(['email' => 'alex@example.test']);

        $response = $this->post(route('register.store'), [
            'name' => 'Alt utilizator',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_rejects_passwords_that_do_not_meet_the_policy(): void
    {
        $invalidPasswords = [
            'TooShort123',
            'OnlyLettersHere',
            '123456789012',
        ];

        foreach ($invalidPasswords as $password) {
            $response = $this->from(route('register'))->post(route('register.store'), [
                'name' => 'Alex Popescu',
                'email' => 'alex@example.test',
                'password' => $password,
                'password_confirmation' => $password,
                'terms' => '1',
            ]);

            $response->assertSessionHasErrors('password');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_incorrect_password_confirmation(): void
    {
        $this->fakePasswordBreachCheck();

        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Different-Password-123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_password_found_in_known_breaches(): void
    {
        $password = 'Compromised-Password-123';
        $passwordHash = strtoupper(sha1($password));
        $hashPrefix = substr($passwordHash, 0, 5);
        $hashSuffix = substr($passwordHash, 5);

        Http::fake([
            "api.pwnedpasswords.com/range/{$hashPrefix}" => Http::response("{$hashSuffix}:100", 200),
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_does_not_accept_an_unexpected_terms_timestamp(): void
    {
        $this->fakePasswordBreachCheck();

        $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
            'terms' => '1',
            'terms_accepted_at' => '2000-01-01 00:00:00',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'alex@example.test')->firstOrFail();

        $this->assertTrue($user->terms_accepted_at->greaterThan(now()->subMinute()));
    }

    public function test_login_authenticates_and_remembers_the_user_when_requested(): void
    {
        $user = User::factory()->create([
            'email' => 'alex@example.test',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'alex@example.test',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($response->getCookie(Auth::guard()->getRecallerName()));
    }

    public function test_login_rejects_invalid_credentials_with_a_validation_error(): void
    {
        User::factory()->create([
            'email' => 'alex@example.test',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'alex@example.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $payload = [
            'email' => 'blocked@example.test',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $payload);
        }

        $this->post(route('login.store'), $payload)->assertTooManyRequests();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['private-session-value' => 'must-be-cleared'])
            ->post(route('logout'));

        $response->assertRedirect('/');
        $response->assertSessionMissing('private-session-value');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_cannot_open_the_profile(): void
    {
        $response = $this->get(route('profile.edit'));

        $response->assertRedirect(route('login'));
    }

    public function test_unauthenticated_users_cannot_access_fortify_protected_routes(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('verification.verify', [
            'id' => 1,
            'hash' => str_repeat('a', 40),
        ]))->assertRedirect(route('login'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('verification.send'))->assertRedirect(route('login'));
        $this->post(route('password.confirm.store'), [
            'password' => 'current-password',
        ])->assertRedirect(route('login'));
        $this->get(route('password.confirmation'))->assertRedirect(route('login'));
        $this->put(route('user-profile-information.update'), [
            'name' => 'Nume',
            'email' => 'alex@example.test',
        ])->assertRedirect(route('login'));
        $this->put(route('user-password.update'), [
            'current_password' => 'current-password',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
        ])->assertRedirect(route('login'));
    }

    private function fakePasswordBreachCheck(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);
    }
}

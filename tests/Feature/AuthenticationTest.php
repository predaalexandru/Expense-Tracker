<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $response = $this->post(route('register.store'), [
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'password' => 'Secure-Password-123!',
            'password_confirmation' => 'Secure-Password-123!',
        ]);

        $response->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('users', 0);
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
}

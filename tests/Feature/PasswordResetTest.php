<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_password_recovery_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'alex@example.test']);

        $response = $this->post(route('password.email'), [
            'email' => 'alex@example.test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_recovery_handles_an_unknown_email_without_sending_a_notification(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'unknown@example.test',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_valid_reset_token_changes_the_users_password(): void
    {
        $this->fakePasswordBreachCheck();

        $user = User::factory()->create(['email' => 'alex@example.test']);
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-Secure-Password-123!',
            'password_confirmation' => 'New-Secure-Password-123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $this->assertTrue(Hash::check('New-Secure-Password-123!', $user->fresh()->password));
    }

    public function test_password_reset_rejects_an_invalid_token(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.test']);

        $response = $this->from(route('password.reset', ['token' => 'invalid-token']))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'New-Secure-Password-123!',
            ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_rejects_an_expired_token(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.test']);
        $token = Password::createToken($user);
        $this->travel(61)->minutes();

        $response = $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'New-Secure-Password-123!',
            ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_password_reset_token_cannot_be_reused(): void
    {
        $this->fakePasswordBreachCheck();
        $user = User::factory()->create(['email' => 'alex@example.test']);
        $token = Password::createToken($user);
        $payload = [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-Secure-Password-123!',
            'password_confirmation' => 'New-Secure-Password-123!',
        ];

        $this->post(route('password.update'), $payload)->assertRedirect();

        $response = $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), $payload);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('New-Secure-Password-123!', $user->fresh()->password));
    }

    public function test_password_recovery_is_throttled_for_repeated_requests(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'alex@example.test']);
        $payload = ['email' => $user->email];

        $this->post(route('password.email'), $payload)->assertRedirect();
        $response = $this->from(route('password.request'))->post(route('password.email'), $payload);

        $response->assertSessionHasErrors('email');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_password_reset_rejects_passwords_that_do_not_meet_the_shared_policy(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.test']);

        foreach (['TooShort123', 'OnlyLettersHere', '123456789012'] as $password) {
            $token = Password::createToken($user);
            $response = $this->from(route('password.reset', ['token' => $token]))
                ->post(route('password.update'), [
                    'token' => $token,
                    'email' => $user->email,
                    'password' => $password,
                    'password_confirmation' => $password,
                ]);

            $response->assertSessionHasErrors('password');
        }

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_rejects_an_incorrect_confirmation(): void
    {
        $this->fakePasswordBreachCheck();
        $user = User::factory()->create(['email' => 'alex@example.test']);
        $token = Password::createToken($user);

        $response = $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'Different-Password-123!',
            ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    private function fakePasswordBreachCheck(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);
    }
}

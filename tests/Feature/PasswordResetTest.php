<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_valid_reset_token_changes_the_users_password(): void
    {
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
}

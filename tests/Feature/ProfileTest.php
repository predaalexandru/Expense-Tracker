<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_profile_shows_account_information_without_sensitive_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('private-password'),
            'remember_token' => 'private-remember-token',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee($user->name);
        $response->assertSee($user->email);
        $response->assertDontSee($user->password);
        $response->assertDontSee('private-remember-token');
    }

    public function test_profile_update_changes_only_the_authenticated_users_name_and_email(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'name' => 'Alex Popescu',
            'email' => 'alex@example.test',
            'terms_accepted_at' => now()->subDay(),
        ]);
        $otherUser = User::factory()->create([
            'name' => 'Alt utilizator',
            'email' => 'other@example.test',
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => 'alex@example.test',
            'token' => hash('sha256', 'old-reset-token'),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->put(route('user-profile-information.update'), [
            'id' => $otherUser->id,
            'name' => 'Alex Nou',
            'email' => 'alex-new@example.test',
            'default_currency' => 'EUR',
            'timezone' => 'Asia/Tokyo',
            'locale' => 'en',
            'terms_accepted_at' => '2000-01-01 00:00:00',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Alex Nou',
            'email' => 'alex-new@example.test',
            'email_verified_at' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'terms_accepted_at' => $user->terms_accepted_at->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'default_currency' => 'EUR',
            'timezone' => 'Asia/Tokyo',
            'locale' => 'en',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'name' => 'Alt utilizator',
            'email' => 'other@example.test',
        ]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'alex@example.test']);
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    public function test_profile_update_rejects_an_email_used_by_another_user(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.test']);
        User::factory()->create(['email' => 'other@example.test']);

        $response = $this->actingAs($user)
            ->put(route('user-profile-information.update'), [
                'name' => $user->name,
                'email' => 'other@example.test',
                'default_currency' => 'RON',
                'timezone' => 'Europe/Bucharest',
                'locale' => 'ro',
            ]);

        $response->assertSessionHasErrorsIn('updateProfileInformation', ['email']);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'alex@example.test',
        ]);
    }

    public function test_unauthenticated_user_cannot_update_a_profile(): void
    {
        $user = User::factory()->create(['name' => 'Alex Popescu']);

        $response = $this->put(route('user-profile-information.update'), [
            'name' => 'Nume schimbat',
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Alex Popescu',
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);

        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'incorrect-password',
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'New-Secure-Password-123!',
            ]);

        $response->assertSessionHasErrorsIn('updatePassword', ['current_password']);
        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_password_change_updates_the_password_after_current_password_validation(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);

        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'current-password',
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'New-Secure-Password-123!',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'password-updated');
        $this->assertTrue(Hash::check('New-Secure-Password-123!', $user->fresh()->password));
    }

    public function test_password_change_rejects_passwords_that_do_not_meet_the_shared_policy(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        foreach (['TooShort123', 'OnlyLettersHere', '123456789012'] as $password) {
            $response = $this->actingAs($user)
                ->put(route('user-password.update'), [
                    'current_password' => 'current-password',
                    'password' => $password,
                    'password_confirmation' => $password,
                ]);

            $response->assertSessionHasErrorsIn('updatePassword', ['password']);
        }

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_an_incorrect_confirmation(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);

        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'current-password',
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'Different-Password-123!',
            ]);

        $response->assertSessionHasErrorsIn('updatePassword', ['password']);
        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }
}

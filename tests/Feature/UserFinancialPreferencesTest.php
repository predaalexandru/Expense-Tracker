<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserFinancialPreferencesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authenticated_user_can_update_financial_preferences(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('user-profile-information.update'), [
            ...$this->validProfileInput($user),
            'default_currency' => 'KWD',
            'timezone' => 'Asia/Tokyo',
            'locale' => 'en',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'default_currency' => 'KWD',
            'timezone' => 'Asia/Tokyo',
            'locale' => 'en',
        ]);
    }

    public function test_profile_update_rejects_unsupported_financial_preferences(): void
    {
        $user = User::factory()->create();
        $invalidInputs = [
            ['default_currency' => 'ABC', 'field' => 'default_currency'],
            ['timezone' => 'Not/A-Timezone', 'field' => 'timezone'],
            ['locale' => 'fr', 'field' => 'locale'],
        ];

        foreach ($invalidInputs as $invalidInput) {
            $response = $this->actingAs($user)->put(route('user-profile-information.update'), [
                ...$this->validProfileInput($user),
                $invalidInput['field'] => $invalidInput[array_key_first($invalidInput)],
            ]);

            $response->assertSessionHasErrorsIn('updateProfileInformation', [$invalidInput['field']]);
        }

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'default_currency' => 'RON',
            'timezone' => 'Europe/Bucharest',
            'locale' => 'ro',
        ]);
    }

    public function test_financial_preference_migration_can_be_rolled_back_and_reapplied(): void
    {
        $user = User::factory()->create();
        $migration = require database_path('migrations/2026_11_29_184932_add_financial_preferences_to_users_table.php');

        $migration->down();

        $this->assertFalse(Schema::hasColumn('users', 'default_currency'));
        $this->assertFalse(Schema::hasColumn('users', 'timezone'));
        $this->assertFalse(Schema::hasColumn('users', 'locale'));

        $migration->up();

        $this->assertTrue(Schema::hasColumns('users', ['default_currency', 'timezone', 'locale']));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'default_currency' => 'RON',
            'timezone' => 'Europe/Bucharest',
            'locale' => 'ro',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validProfileInput(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'default_currency' => $user->default_currency,
            'timezone' => $user->timezone,
            'locale' => $user->locale,
        ];
    }
}

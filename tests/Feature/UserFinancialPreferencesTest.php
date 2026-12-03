<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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

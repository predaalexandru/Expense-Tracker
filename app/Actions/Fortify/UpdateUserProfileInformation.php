<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\CurrencyRegistry;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'default_currency' => [
                'required',
                'string',
                Rule::in(array_keys(CurrencyRegistry::supportedCurrencies())),
            ],
            'timezone' => ['required', 'string', 'max:64', 'timezone'],
            'locale' => [
                'required',
                'string',
                'max:10',
                Rule::in(array_keys(config('user_preferences.supported_locales', []))),
            ],
        ])->validateWithBag('updateProfileInformation');

        if ($validated['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $passwordBroker = config('fortify.passwords', config('auth.defaults.passwords', 'users'));
            $passwordBrokerConfig = config("auth.passwords.{$passwordBroker}", []);
            $connectionName = $user->getConnectionName() ?? DB::getDefaultConnection();
            $tokenConnectionName = $passwordBrokerConfig['connection'] ?? DB::getDefaultConnection();

            if ($tokenConnectionName !== $connectionName) {
                throw new \LogicException('Email changes require password reset tokens to use the user database connection.');
            }

            $connection = DB::connection($connectionName);
            $tokenTable = $passwordBrokerConfig['table'] ?? 'password_reset_tokens';

            if ($tokenTable !== 'password_reset_tokens') {
                throw new \LogicException('Email changes require the standard password reset token table and its user foreign key.');
            }

            $connection->transaction(function () use ($connection, $tokenTable, $user, $validated): void {
                $connection->table($tokenTable)
                    ->where('email', $user->email)
                    ->delete();

                $this->updateVerifiedUser($user, $validated);
            });

            $user->sendEmailVerificationNotification();
        } else {
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'default_currency' => $validated['default_currency'],
                'timezone' => $validated['timezone'],
                'locale' => $validated['locale'],
            ])->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'default_currency' => $input['default_currency'],
            'timezone' => $input['timezone'],
            'locale' => $input['locale'],
            'email_verified_at' => null,
        ])->save();
    }
}

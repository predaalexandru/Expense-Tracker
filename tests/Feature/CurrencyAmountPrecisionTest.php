<?php

namespace Tests\Feature;

use App\Rules\CurrencyAmountPrecision;
use App\Support\CurrencyRegistry;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CurrencyAmountPrecisionTest extends TestCase
{
    public static function validAmountsByCurrency(): array
    {
        return [
            'RON has two fractional digits' => ['RON', '125.50'],
            'EUR has two fractional digits' => ['EUR', '125.50'],
            'USD has two fractional digits' => ['USD', '125.50'],
            'JPY has no fractional digits' => ['JPY', '125'],
            'KWD has three fractional digits' => ['KWD', '125.500'],
        ];
    }

    public static function invalidAmountsByCurrency(): array
    {
        return [
            'RON exceeds two fractional digits' => ['RON', '125.501'],
            'EUR exceeds two fractional digits' => ['EUR', '125.501'],
            'USD exceeds two fractional digits' => ['USD', '125.501'],
            'JPY contains fractional digits' => ['JPY', '125.0'],
            'KWD exceeds three fractional digits' => ['KWD', '125.5001'],
            'scientific notation is rejected' => ['USD', '1e3'],
            'float input is rejected' => ['USD', 1.25],
            'unsupported currency is rejected' => ['XXX', '125.00'],
        ];
    }

    #[DataProvider('validAmountsByCurrency')]
    public function test_amount_validation_accepts_the_supported_currency_precision(string $currency, string $amount): void
    {
        $validator = Validator::make(
            ['amount' => $amount],
            ['amount' => ['required', 'string', new CurrencyAmountPrecision($currency)]],
        );

        $this->assertTrue($validator->passes());
    }

    #[DataProvider('invalidAmountsByCurrency')]
    public function test_amount_validation_rejects_invalid_currency_precision(string $currency, mixed $amount): void
    {
        $validator = Validator::make(
            ['amount' => $amount],
            ['amount' => ['required', 'string', new CurrencyAmountPrecision($currency)]],
        );

        $this->assertTrue($validator->fails());
    }

    public function test_currency_registry_is_the_single_source_for_currency_precision(): void
    {
        $this->assertSame([
            'RON' => 2,
            'EUR' => 2,
            'USD' => 2,
            'JPY' => 0,
            'KWD' => 3,
        ], CurrencyRegistry::supportedCurrencies());
        $this->assertSame('RON', config('currencies.default'));
    }
}

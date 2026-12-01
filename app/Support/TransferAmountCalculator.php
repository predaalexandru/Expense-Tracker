<?php

namespace App\Support;

class TransferAmountCalculator
{
    private const int SOURCE_SCALE = 4;

    private const int RATE_SCALE = 10;

    private const int DATABASE_AMOUNT_INTEGER_DIGITS = 15;

    public function normalizeSourceAmount(string $sourceAmount): string
    {
        return $this->formatFixedScale($this->decimalUnits($sourceAmount, self::SOURCE_SCALE), self::SOURCE_SCALE);
    }

    public function normalizeExchangeRate(string $exchangeRate): string
    {
        return $this->formatFixedScale($this->decimalUnits($exchangeRate, self::RATE_SCALE), self::RATE_SCALE);
    }

    public function isExactlyOne(string $exchangeRate): bool
    {
        return $this->decimalUnits($exchangeRate, self::RATE_SCALE) === '10000000000';
    }

    public function calculateDestinationAmount(string $sourceAmount, string $exchangeRate, int $precision): ?string
    {
        if ($precision < 0 || $precision > self::SOURCE_SCALE) {
            throw new \InvalidArgumentException('Destination currency precision must be between zero and four.');
        }

        $sourceUnits = $this->decimalUnits($sourceAmount, self::SOURCE_SCALE);
        $rateUnits = $this->decimalUnits($exchangeRate, self::RATE_SCALE);
        $product = $this->multiplyIntegers($sourceUnits, $rateUnits);
        $scaledProduct = str_pad($product, self::SOURCE_SCALE + self::RATE_SCALE + 1, '0', STR_PAD_LEFT);
        $discardedDigits = self::SOURCE_SCALE + self::RATE_SCALE - $precision;
        $retainedLength = strlen($scaledProduct) - $discardedDigits;
        $roundedMinorUnits = substr($scaledProduct, 0, $retainedLength);

        if ($scaledProduct[$retainedLength] >= '5') {
            $roundedMinorUnits = $this->incrementInteger($roundedMinorUnits);
        }

        $wholeAmount = $precision === 0
            ? $roundedMinorUnits
            : substr($roundedMinorUnits, 0, -$precision);
        $wholeAmount = ltrim($wholeAmount === '' ? '0' : $wholeAmount, '0');

        if (strlen($wholeAmount === '' ? '0' : $wholeAmount) > self::DATABASE_AMOUNT_INTEGER_DIGITS) {
            return null;
        }

        $destinationUnits = $roundedMinorUnits.str_repeat('0', self::SOURCE_SCALE - $precision);

        return $this->formatFixedScale($destinationUnits, self::SOURCE_SCALE);
    }

    private function decimalUnits(string $amount, int $scale): string
    {
        if (! preg_match('/^(\d+)(?:\.(\d+))?$/D', $amount, $matches)) {
            throw new \InvalidArgumentException('Decimal values must use unsigned plain decimal notation.');
        }

        $fraction = $matches[2] ?? '';

        if (strlen($fraction) > $scale) {
            throw new \InvalidArgumentException('Decimal value has more fractional digits than its supported scale.');
        }

        return ltrim($matches[1].str_pad($fraction, $scale, '0'), '0') ?: '0';
    }

    private function formatFixedScale(string $units, int $scale): string
    {
        $units = str_pad($units, $scale + 1, '0', STR_PAD_LEFT);

        if ($scale === 0) {
            return $units;
        }

        return substr($units, 0, -$scale).'.'.substr($units, -$scale);
    }

    private function multiplyIntegers(string $left, string $right): string
    {
        $leftDigits = array_map('intval', str_split($left));
        $rightDigits = array_map('intval', str_split($right));
        $product = array_fill(0, count($leftDigits) + count($rightDigits), 0);

        for ($leftIndex = count($leftDigits) - 1; $leftIndex >= 0; $leftIndex--) {
            $carry = 0;

            for ($rightIndex = count($rightDigits) - 1; $rightIndex >= 0; $rightIndex--) {
                $productIndex = $leftIndex + $rightIndex + 1;
                $digitProduct = ($leftDigits[$leftIndex] * $rightDigits[$rightIndex]) + $product[$productIndex] + $carry;
                $product[$productIndex] = $digitProduct % 10;
                $carry = intdiv($digitProduct, 10);
            }

            $product[$leftIndex] += $carry;
        }

        return ltrim(implode('', $product), '0') ?: '0';
    }

    private function incrementInteger(string $integer): string
    {
        $digits = str_split($integer);

        for ($index = count($digits) - 1; $index >= 0; $index--) {
            if ($digits[$index] !== '9') {
                $digits[$index] = (string) ((int) $digits[$index] + 1);

                return implode('', $digits);
            }

            $digits[$index] = '0';
        }

        return '1'.implode('', $digits);
    }
}

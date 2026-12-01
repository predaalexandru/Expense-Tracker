<?php

namespace App\Support;

class DecimalAmountArithmetic
{
    private const int SCALE = 4;

    public function addSigned(string $left, string $right): string
    {
        [$leftSign, $leftUnits] = $this->signedUnits($left);
        [$rightSign, $rightUnits] = $this->signedUnits($right);

        if ($leftSign === $rightSign) {
            return $this->formatSignedUnits($this->addIntegers($leftUnits, $rightUnits), $leftSign);
        }

        $comparison = $this->compareIntegers($leftUnits, $rightUnits);

        if ($comparison === 0) {
            return '0.0000';
        }

        return $comparison > 0
            ? $this->formatSignedUnits($this->subtractIntegers($leftUnits, $rightUnits), $leftSign)
            : $this->formatSignedUnits($this->subtractIntegers($rightUnits, $leftUnits), $rightSign);
    }

    public function subtractSigned(string $left, string $right): string
    {
        [$rightSign, $rightUnits] = $this->signedUnits($right);

        return $this->addSigned($left, $this->formatSignedUnits($rightUnits, -$rightSign));
    }

    public function formatAtPrecision(string $amount, int $precision): string
    {
        if ($precision < 0 || $precision > self::SCALE) {
            throw new \InvalidArgumentException('Currency precision must be between zero and four.');
        }

        [$sign, $units] = $this->signedUnits($amount);
        $fixedAmount = $this->formatUnits($units);
        [$integer, $fraction] = explode('.', $fixedAmount, 2);

        if (trim(substr($fraction, $precision), '0') !== '') {
            throw new \InvalidArgumentException('Amount contains digits beyond the currency precision.');
        }

        $formatted = $precision === 0 ? $integer : $integer.'.'.substr($fraction, 0, $precision);

        return $sign < 0 ? '-'.$formatted : $formatted;
    }

    public function add(string $left, string $right): string
    {
        return $this->formatUnits($this->addIntegers($this->units($left), $this->units($right)));
    }

    public function subtract(string $left, string $right): string
    {
        $leftUnits = $this->units($left);
        $rightUnits = $this->units($right);
        $comparison = $this->compareIntegers($leftUnits, $rightUnits);

        if ($comparison === 0) {
            return '0.0000';
        }

        return ($comparison < 0 ? '-' : '').$this->formatUnits(
            $comparison < 0
                ? $this->subtractIntegers($rightUnits, $leftUnits)
                : $this->subtractIntegers($leftUnits, $rightUnits)
        );
    }

    public function compare(string $left, string $right): int
    {
        return $this->compareIntegers($this->units($left), $this->units($right));
    }

    public function isAtLeastPercentage(string $amount, string $limit, int $percentage): bool
    {
        if ($percentage < 0 || $percentage > 100) {
            throw new \InvalidArgumentException('Percentage must be between zero and one hundred.');
        }

        return $this->compareIntegers(
            $this->multiplyBySmallInteger($this->units($amount), 100),
            $this->multiplyBySmallInteger($this->units($limit), $percentage),
        ) >= 0;
    }

    public function percentageChange(string $current, string $previous): ?string
    {
        [$previousSign, $previousUnits] = $this->signedUnits($previous);

        if ($previousUnits === '0') {
            return null;
        }

        $difference = $this->subtractSigned($current, $previous);
        [$differenceSign, $differenceUnits] = $this->signedUnits($difference);
        $numerator = $this->multiplyBySmallInteger($differenceUnits, 1000);
        [$tenths, $remainder] = $this->divideIntegers($numerator, $previousUnits);

        if ($this->compareIntegers($this->multiplyBySmallInteger($remainder, 2), $previousUnits) >= 0) {
            $tenths = $this->addIntegers($tenths, '1');
        }

        $tenths = str_pad($tenths, 2, '0', STR_PAD_LEFT);
        $formatted = substr($tenths, 0, -1).'.'.substr($tenths, -1);

        return $differenceSign * $previousSign < 0 ? '-'.$formatted : $formatted;
    }

    public function percentageUsed(string $spent, string $limit): string
    {
        $numerator = $this->multiplyBySmallInteger($this->units($spent), 1000);
        [$quotient, $remainder] = $this->divideIntegers($numerator, $this->units($limit));

        if ($this->compareIntegers($this->multiplyBySmallInteger($remainder, 2), $this->units($limit)) >= 0) {
            $quotient = $this->addIntegers($quotient, '1');
        }

        $quotient = str_pad($quotient, 2, '0', STR_PAD_LEFT);

        return substr($quotient, 0, -1).'.'.substr($quotient, -1);
    }

    private function units(string $amount): string
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,4}))?$/D', $amount, $matches)) {
            throw new \InvalidArgumentException('Amount must be a non-negative decimal string with up to four fraction digits.');
        }

        return ltrim($matches[1].str_pad($matches[2] ?? '', self::SCALE, '0'), '0') ?: '0';
    }

    /** @return array{int, string} */
    private function signedUnits(string $amount): array
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,4}))?$/D', $amount, $matches)) {
            throw new \InvalidArgumentException('Amount must be a signed plain decimal string with up to four fraction digits.');
        }

        $units = ltrim($matches[2].str_pad($matches[3] ?? '', self::SCALE, '0'), '0') ?: '0';

        return [$matches[1] === '-' && $units !== '0' ? -1 : 1, $units];
    }

    private function formatUnits(string $units): string
    {
        $padded = str_pad($units, self::SCALE + 1, '0', STR_PAD_LEFT);

        return substr($padded, 0, -self::SCALE).'.'.substr($padded, -self::SCALE);
    }

    private function formatSignedUnits(string $units, int $sign): string
    {
        return ($sign < 0 && ltrim($units, '0') !== '' ? '-' : '').$this->formatUnits($units);
    }

    private function addIntegers(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $length = max(strlen($left), strlen($right));
        $carry = 0;
        $result = '';

        for ($index = 0; $index < $length; $index++) {
            $sum = (int) ($left[$index] ?? '0') + (int) ($right[$index] ?? '0') + $carry;
            $result .= (string) ($sum % 10);
            $carry = intdiv($sum, 10);
        }

        if ($carry > 0) {
            $result .= (string) $carry;
        }

        return strrev($result);
    }

    private function subtractIntegers(string $larger, string $smaller): string
    {
        $larger = strrev($larger);
        $smaller = strrev($smaller);
        $borrow = 0;
        $result = '';

        for ($index = 0, $length = strlen($larger); $index < $length; $index++) {
            $digit = (int) $larger[$index] - (int) ($smaller[$index] ?? '0') - $borrow;
            $borrow = $digit < 0 ? 1 : 0;
            $result .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }

        return ltrim(strrev($result), '0') ?: '0';
    }

    private function compareIntegers(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0';
        $right = ltrim($right, '0') ?: '0';

        return strlen($left) <=> strlen($right) ?: strcmp($left, $right) <=> 0;
    }

    private function multiplyBySmallInteger(string $number, int $multiplier): string
    {
        $carry = 0;
        $result = '';

        for ($index = strlen($number) - 1; $index >= 0; $index--) {
            $product = ((int) $number[$index] * $multiplier) + $carry;
            $result .= (string) ($product % 10);
            $carry = intdiv($product, 10);
        }

        while ($carry > 0) {
            $result .= (string) ($carry % 10);
            $carry = intdiv($carry, 10);
        }

        return strrev($result);
    }

    /** @return array{string, string} */
    private function divideIntegers(string $dividend, string $divisor): array
    {
        $quotient = '';
        $remainder = '0';

        foreach (str_split($dividend) as $digit) {
            $remainder = ltrim(($remainder === '0' ? '' : $remainder).$digit, '0') ?: '0';
            $quotientDigit = 0;

            while ($this->compareIntegers($remainder, $divisor) >= 0) {
                $remainder = $this->subtractIntegers($remainder, $divisor);
                $quotientDigit++;
            }

            $quotient .= (string) $quotientDigit;
        }

        return [ltrim($quotient, '0') ?: '0', $remainder];
    }
}

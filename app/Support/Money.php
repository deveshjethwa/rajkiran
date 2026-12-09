<?php

namespace App\Support;

/**
 * Money helpers. All arithmetic is performed in paise (integers) to avoid
 * floating point rounding errors; values are stored as DECIMAL(12,2).
 */
class Money
{
    public static function toPaise(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    public static function fromPaise(int $paise): float
    {
        return round($paise / 100, 2);
    }

    /**
     * Percentage of an amount in paise, rounded half-up to the nearest paisa.
     */
    public static function percentOf(int $paise, float|string $rate): int
    {
        return (int) round($paise * ((float) $rate) / 100);
    }

    public static function format(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $value = (float) ($amount ?? 0);
        $negative = $value < 0;
        $value = abs($value);

        [$whole, $fraction] = explode('.', number_format($value, 2, '.', ''));

        $lastThree = substr($whole, -3);
        $rest = substr($whole, 0, -3);

        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $whole = $rest.','.$lastThree;
        }

        $symbol = $withSymbol ? (string) app(Settings::class)->get('currency_symbol', '₹') : '';

        return ($negative ? '-' : '').$symbol.$whole.'.'.$fraction;
    }

    /**
     * Amount in Indian words, used on invoices.
     */
    public static function inWords(float|int|string $amount): string
    {
        $value = round((float) $amount, 2);
        $rupees = (int) floor($value);
        $paise = (int) round(($value - $rupees) * 100);

        $words = $rupees === 0 ? 'Zero' : self::numberToWords($rupees);
        $result = 'Rupees '.$words;

        if ($paise > 0) {
            $result .= ' and '.self::numberToWords($paise).' Paise';
        }

        return $result.' Only';
    }

    protected static function numberToWords(int $number): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return trim($tens[intdiv($n, 10)].' '.$ones[$n % 10]);
        };

        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$divisor, $label]) {
            if ($number >= $divisor) {
                $chunk = intdiv($number, $divisor);
                $parts[] = ($chunk >= 100 ? self::numberToWords($chunk) : $twoDigits($chunk)).' '.$label;
                $number %= $divisor;
            }
        }

        if ($number > 0) {
            $parts[] = $twoDigits($number);
        }

        return implode(' ', $parts);
    }
}

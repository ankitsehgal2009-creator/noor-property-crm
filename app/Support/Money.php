<?php

namespace App\Support;

/** Indian money formatting: ₹ 1,25,00,000 and short forms like ₹ 1.25 Cr / ₹ 45 L. */
class Money
{
    public static function inr($amount, bool $symbol = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = round((float) $amount);
        $neg = $amount < 0;
        $n = (string) abs($amount);
        $last3 = substr($n, -3);
        $rest = substr($n, 0, -3);
        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $n = $rest.','.$last3;
        }
        return ($neg ? '-' : '').($symbol ? '₹ ' : '').$n;
    }

    public static function short($amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $a = (float) $amount;
        if ($a >= 1e7) {
            return '₹ '.rtrim(rtrim(number_format($a / 1e7, 2), '0'), '.').' Cr';
        }
        if ($a >= 1e5) {
            return '₹ '.rtrim(rtrim(number_format($a / 1e5, 2), '0'), '.').' L';
        }
        return static::inr($a);
    }
}

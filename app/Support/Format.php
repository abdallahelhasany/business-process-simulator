<?php

namespace App\Support;

final class Format
{
    /** Minutes as "7.5 min" or "2 h 05 min" for long spans. */
    public static function minutes(float $m): string
    {
        if ($m >= 120) {
            $h = intdiv((int) round($m), 60);

            return sprintf('%d h %02d min', $h, (int) round($m) - $h * 60);
        }

        return rtrim(rtrim(number_format($m, 1, '.', ''), '0'), '.').' min';
    }

    public static function percent(float $ratio): string
    {
        return number_format($ratio * 100, 0).'%';
    }

    public static function signed(float $v, int $decimals = 1): string
    {
        $s = number_format(abs($v), $decimals, '.', '');

        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')).$s;
    }
}

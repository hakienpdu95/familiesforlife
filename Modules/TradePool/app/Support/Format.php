<?php

namespace Modules\TradePool\Support;

class Format
{
    public static function qty(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $number = (float) $value;

        return number_format($number, fmod($number, 1.0) === 0.0 ? 0 : 2, ',', '.');
    }

    public static function vnd(mixed $value): string
    {
        return $value === null || $value === '' ? '—' : number_format((float) $value, 0, ',', '.').' đ';
    }

    public static function pct(?float $ratio, int $decimals = 1): string
    {
        return $ratio === null ? '—' : number_format($ratio * 100, $decimals, ',', '.').'%';
    }
}

<?php

namespace Modules\ProvinceShowcase\Enums;

enum ActivityDatePrecision: string
{
    case Day = 'day';
    case Month = 'month';
    case Quarter = 'quarter';
    case Year = 'year';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Day => __('Ngày cụ thể'),
            self::Month => __('Theo tháng'),
            self::Quarter => __('Theo quý'),
            self::Year => __('Cả năm'),
            self::Unknown => __('Chưa xác định'),
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'text' => $s->label()], self::cases());
    }
}

<?php

namespace Modules\ProvinceShowcase\Enums;

enum ActivityFormat: string
{
    case InPerson = 'in_person';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::InPerson => __('Trực tiếp'),
            self::Online => __('Trực tuyến'),
            self::Hybrid => __('Kết hợp'),
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'text' => $s->label()], self::cases());
    }
}

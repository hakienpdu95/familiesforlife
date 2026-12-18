<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum PriceBasis: string
{
    use HasOptions;

    case EX_WORKS = 'ex_works';
    case DELIVERED_HN = 'delivered_hn';

    public function label(): string
    {
        return match ($this) {
            self::EX_WORKS => __('Giá tại xưởng'),
            self::DELIVERED_HN => __('Giá giao Hà Nội'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::EX_WORKS => 'badge-ghost',
            self::DELIVERED_HN => 'badge-info',
        };
    }
}

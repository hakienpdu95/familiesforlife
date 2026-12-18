<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum DropReason: string
{
    use HasOptions;

    case OUT_OF_SEASON = 'out_of_season';
    case QUALITY = 'quality';
    case PRICE = 'price';
    case LOGISTICS = 'logistics';
    case BUYER_STOPPED = 'buyer_stopped';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::OUT_OF_SEASON => __('Hết mùa vụ'),
            self::QUALITY => __('Chất lượng'),
            self::PRICE => __('Giá'),
            self::LOGISTICS => __('Vận chuyển'),
            self::BUYER_STOPPED => __('Bên mua dừng'),
            self::OTHER => __('Khác'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::OUT_OF_SEASON => 'badge-ghost',
            self::QUALITY => 'badge-ghost',
            self::PRICE => 'badge-ghost',
            self::LOGISTICS => 'badge-ghost',
            self::BUYER_STOPPED => 'badge-ghost',
            self::OTHER => 'badge-ghost',
        };
    }
}

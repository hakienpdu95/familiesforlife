<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum FollowupBlocker: string
{
    use HasOptions;

    case PRICE = 'price';
    case QUALITY = 'quality';
    case SLOW_SELLTHROUGH = 'slow_sellthrough';
    case LOGISTICS = 'logistics';
    case SUPPLIER_OUT = 'supplier_out';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PRICE => __('Giá'),
            self::QUALITY => __('Chất lượng'),
            self::SLOW_SELLTHROUGH => __('Bán chậm'),
            self::LOGISTICS => __('Vận chuyển'),
            self::SUPPLIER_OUT => __('Cơ sở hết hàng'),
            self::OTHER => __('Khác'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PRICE => 'badge-ghost',
            self::QUALITY => 'badge-ghost',
            self::SLOW_SELLTHROUGH => 'badge-ghost',
            self::LOGISTICS => 'badge-ghost',
            self::SUPPLIER_OUT => 'badge-ghost',
            self::OTHER => 'badge-ghost',
        };
    }
}

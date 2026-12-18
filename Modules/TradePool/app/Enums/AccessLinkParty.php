<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum AccessLinkParty: string
{
    use HasOptions;

    case SUPPLIER = 'supplier';
    case BUYER = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::SUPPLIER => __('Cơ sở sản xuất'),
            self::BUYER => __('Bên mua'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SUPPLIER => 'badge-ghost',
            self::BUYER => 'badge-ghost',
        };
    }
}

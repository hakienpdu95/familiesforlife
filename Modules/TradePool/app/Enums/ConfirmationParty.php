<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum ConfirmationParty: string
{
    use HasOptions;

    case ADMIN = 'admin';
    case BUYER = 'buyer';
    case SUPPLIER = 'supplier';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => __('Đầu mối platform'),
            self::BUYER => __('Bên mua'),
            self::SUPPLIER => __('Cơ sở sản xuất'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ADMIN => 'badge-ghost',
            self::BUYER => 'badge-primary',
            self::SUPPLIER => 'badge-secondary',
        };
    }

    public static function fromLinkParty(AccessLinkParty $party): self
    {
        return self::from($party->value);
    }
}

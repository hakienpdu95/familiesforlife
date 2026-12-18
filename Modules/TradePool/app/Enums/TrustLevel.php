<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum TrustLevel: string
{
    use HasOptions;

    case ADMIN_ENTERED = 'admin_entered';
    case EVIDENCED = 'evidenced';
    case BUYER_CONFIRMED = 'buyer_confirmed';
    case BOTH_CONFIRMED = 'both_confirmed';
    case DISPUTED = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN_ENTERED => __('Admin nhập'),
            self::EVIDENCED => __('Có chứng từ'),
            self::BUYER_CONFIRMED => __('Bên mua xác nhận'),
            self::BOTH_CONFIRMED => __('Hai bên xác nhận'),
            self::DISPUTED => __('Có sai lệch'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ADMIN_ENTERED => 'badge-ghost',
            self::EVIDENCED => 'badge-info',
            self::BUYER_CONFIRMED => 'badge-success',
            self::BOTH_CONFIRMED => 'badge-success badge-outline',
            self::DISPUTED => 'badge-error',
        };
    }

    public function isVerified(): bool
    {
        return $this === self::BUYER_CONFIRMED || $this === self::BOTH_CONFIRMED;
    }
}

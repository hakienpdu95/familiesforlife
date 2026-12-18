<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum ConfirmationDecision: string
{
    use HasOptions;

    case CONFIRMED = 'confirmed';
    case DISPUTED = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::CONFIRMED => __('Xác nhận đúng'),
            self::DISPUTED => __('Có sai lệch'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CONFIRMED => 'badge-success',
            self::DISPUTED => 'badge-error',
        };
    }
}

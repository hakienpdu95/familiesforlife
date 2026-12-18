<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum HeadroomDataQuality: string
{
    use HasOptions;

    case VERIFIED = 'verified';
    case ESTIMATED = 'estimated';

    public function label(): string
    {
        return match ($this) {
            self::VERIFIED => __('Đã xác minh'),
            self::ESTIMATED => __('Tạm tính'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::VERIFIED => 'badge-success',
            self::ESTIMATED => 'badge-warning',
        };
    }
}

<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum HeadroomAvailability: string
{
    use HasOptions;

    case AVAILABLE = 'available';
    case LOW = 'low';
    case OUT_OF_SEASON = 'out_of_season';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => __('Đủ hàng'),
            self::LOW => __('Sắp hết'),
            self::OUT_OF_SEASON => __('Hết mùa'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AVAILABLE => 'badge-success',
            self::LOW => 'badge-warning',
            self::OUT_OF_SEASON => 'badge-error',
        };
    }
}

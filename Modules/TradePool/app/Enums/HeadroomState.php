<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum HeadroomState: string
{
    use HasOptions;

    case AVAILABLE = 'available';
    case LOW = 'low';
    case OUT_OF_SEASON = 'out_of_season';
    case STALE = 'stale';
    case UNKNOWN = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => __('Đủ hàng'),
            self::LOW => __('Sắp hết'),
            self::OUT_OF_SEASON => __('Hết mùa'),
            self::STALE => __('Chưa cập nhật'),
            self::UNKNOWN => __('Chưa khai báo'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AVAILABLE => 'badge-success',
            self::LOW => 'badge-warning',
            self::OUT_OF_SEASON => 'badge-error',
            self::STALE => 'badge-neutral',
            self::UNKNOWN => 'badge-ghost',
        };
    }
}

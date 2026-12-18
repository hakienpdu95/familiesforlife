<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum FollowupCheckpoint: string
{
    use HasOptions;

    case DAY_30 = 'day_30';
    case DAY_90 = 'day_90';

    public function label(): string
    {
        return match ($this) {
            self::DAY_30 => __('Mốc 30 ngày'),
            self::DAY_90 => __('Mốc 90 ngày'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DAY_30 => 'badge-info',
            self::DAY_90 => 'badge-primary',
        };
    }

    public function days(): int
    {
        return match ($this) {
            self::DAY_30 => 30,
            self::DAY_90 => 90,
        };
    }
}

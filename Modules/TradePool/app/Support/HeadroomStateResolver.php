<?php

namespace Modules\TradePool\Support;

use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Models\SupplyHeadroom;

class HeadroomStateResolver
{
    public static function resolve(?SupplyHeadroom $latest): HeadroomState
    {
        if ($latest === null) {
            return HeadroomState::UNKNOWN;
        }

        if (self::isStale($latest)) {
            return HeadroomState::STALE;
        }

        return match ($latest->availability) {
            HeadroomAvailability::AVAILABLE => HeadroomState::AVAILABLE,
            HeadroomAvailability::LOW => HeadroomState::LOW,
            HeadroomAvailability::OUT_OF_SEASON => HeadroomState::OUT_OF_SEASON,
        };
    }

    public static function isStale(SupplyHeadroom $latest): bool
    {
        return $latest->created_at->lt(now()->subDays(self::staleDays()));
    }

    public static function staleDays(): int
    {
        return (int) config('tradepool.headroom_stale_days', 45);
    }
}

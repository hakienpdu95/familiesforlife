<?php

namespace Modules\TradePool\Support;

use App\Enums\RoleEnum;

class PriceBasisVisibility
{
    public static function visible(): bool
    {
        return (bool) auth()->user()?->hasRole(RoleEnum::SUPER_ADMIN->value);
    }
}

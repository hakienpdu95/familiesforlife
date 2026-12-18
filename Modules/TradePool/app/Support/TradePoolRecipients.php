<?php

namespace Modules\TradePool\Support;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\TradePool\Models\Deal;

class TradePoolRecipients
{
    /** @return Builder<User> */
    public static function managersQuery(): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->permission('trade-pool.manage')
                ->orWhereHas('roles', fn ($r) => $r->where('name', RoleEnum::SUPER_ADMIN->value)));
    }

    /** @return Collection<int, User> */
    public static function managers(): Collection
    {
        return self::managersQuery()->get();
    }

    /** @return Collection<int, User> */
    public static function forDeal(Deal $deal): Collection
    {
        $deal->loadMissing('owner');

        if ($deal->owner !== null && $deal->owner->is_active) {
            return collect([$deal->owner]);
        }

        return self::managers();
    }
}

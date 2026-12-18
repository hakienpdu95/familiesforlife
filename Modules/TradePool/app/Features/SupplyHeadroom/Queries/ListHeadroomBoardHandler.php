<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Ocop\Models\OcopCategory;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Support\HeadroomStateResolver;

class ListHeadroomBoardHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['ocop_subject_id', 'monthly_capacity', 'updated_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $threshold = now()->subDays(HeadroomStateResolver::staleDays());
        $state = HeadroomState::tryFrom((string) $query->state);
        $categoryIds = $query->categoryId ? OcopCategory::selfAndDescendantIds($query->categoryId) : null;
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'ocop_subject_id';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        $paginator = TradeProductProfile::query()
            ->with([
                'ocopProduct:id,uuid,name,star_rating,category_id',
                'ocopSubject:id,name,province_name',
                'latestHeadroom',
                'currentPriceTiers',
            ])
            ->when($query->listedOnly, fn (Builder $q) => $q->where('is_listed', true))
            ->when($query->search, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('ocopProduct', fn (Builder $p) => $p->where('name', 'like', "%{$query->search}%"))
                ->orWhereHas('ocopSubject', fn (Builder $s) => $s->where('name', 'like', "%{$query->search}%"))))
            ->when($query->provinceCode, fn (Builder $q) => $q->whereHas('ocopSubject', fn (Builder $s) => $s->where('province_code', $query->provinceCode)))
            ->when($categoryIds, fn (Builder $q) => $q->whereHas('ocopProduct', fn (Builder $p) => $p->whereIn('category_id', $categoryIds)))
            ->when($state === HeadroomState::UNKNOWN, fn (Builder $q) => $q->doesntHave('latestHeadroom'))
            ->when($state === HeadroomState::STALE, fn (Builder $q) => $q->whereHas('latestHeadroom', fn (Builder $h) => $h->where('created_at', '<', $threshold)))
            ->when(in_array($state, [HeadroomState::AVAILABLE, HeadroomState::LOW, HeadroomState::OUT_OF_SEASON], true),
                fn (Builder $q) => $q->whereHas('latestHeadroom', fn (Builder $h) => $h->where('availability', $state->value)->where('created_at', '>=', $threshold)))
            ->orderBy($sortField, $sortDir)
            ->orderBy('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();

        $paginator->getCollection()->each(function (TradeProductProfile $profile): void {
            $profile->setAttribute('headroom_state', HeadroomStateResolver::resolve($profile->latestHeadroom));
        });

        return $paginator;
    }
}

<?php

namespace Modules\TradePool\Features\Quotes\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\Ocop\Models\OcopCategory;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Support\HeadroomStateResolver;

class ListQuotableProductsHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        $categoryIds = $query->categoryId ? OcopCategory::selfAndDescendantIds($query->categoryId) : null;

        return TradeProductProfile::query()
            ->where('is_listed', true)
            ->whereIn('ocop_subject_id', TradeSupplierProfile::where('eligibility', SupplierEligibility::ELIGIBLE)->select('ocop_subject_id'))
            ->whereHas('currentPriceTiers')
            ->with(['ocopProduct:id,name,star_rating,category_id', 'ocopSubject:id,name,province_name', 'currentPriceTiers', 'latestHeadroom'])
            ->when($query->search, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('ocopProduct', fn ($p) => $p->where('name', 'like', "%{$query->search}%"))
                ->orWhereHas('ocopSubject', fn ($s) => $s->where('name', 'like', "%{$query->search}%"))))
            ->when($categoryIds, fn ($q) => $q->whereHas('ocopProduct', fn ($p) => $p->whereIn('category_id', $categoryIds)))
            ->orderBy('ocop_subject_id')
            ->limit(300)
            ->get()
            ->each(fn (TradeProductProfile $p) => $p->setAttribute('headroom_state', HeadroomStateResolver::resolve($p->latestHeadroom)));
    }
}

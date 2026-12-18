<?php

namespace Modules\TradePool\Features\WholesalePricing\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\TradePool\Models\WholesalePriceTier;

class ListPriceHistoryHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        return WholesalePriceTier::query()
            ->where('ocop_product_id', $query->ocopProductId)
            ->with('createdBy:id,name')
            ->orderByDesc('effective_from')
            ->orderBy('min_qty')
            ->get()
            ->groupBy(fn (WholesalePriceTier $tier) => $tier->effective_from->toDateString());
    }
}

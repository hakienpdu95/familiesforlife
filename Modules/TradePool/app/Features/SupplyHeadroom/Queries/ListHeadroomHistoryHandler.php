<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\TradePool\Models\SupplyHeadroom;

class ListHeadroomHistoryHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        return SupplyHeadroom::query()
            ->where('ocop_product_id', $query->ocopProductId)
            ->with('recordedBy:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($query->limit)
            ->get();
    }
}

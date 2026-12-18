<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryInterface;

class ListDealableProductsQuery implements QueryInterface
{
    /** @param array<int, int> $excludeProductIds */
    public function __construct(public readonly array $excludeProductIds = []) {}
}

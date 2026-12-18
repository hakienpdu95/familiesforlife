<?php

namespace Modules\TradePool\Features\WholesalePricing\Queries;

use App\Shared\Contracts\QueryInterface;

class ListPriceHistoryQuery implements QueryInterface
{
    public function __construct(public readonly int $ocopProductId) {}
}

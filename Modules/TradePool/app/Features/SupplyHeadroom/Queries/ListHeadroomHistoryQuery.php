<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Queries;

use App\Shared\Contracts\QueryInterface;

class ListHeadroomHistoryQuery implements QueryInterface
{
    public function __construct(
        public readonly int $ocopProductId,
        public readonly int $limit = 50,
    ) {}
}

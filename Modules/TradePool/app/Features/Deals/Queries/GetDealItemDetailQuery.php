<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\DealItem;

class GetDealItemDetailQuery implements QueryInterface
{
    public function __construct(public readonly DealItem $item) {}
}

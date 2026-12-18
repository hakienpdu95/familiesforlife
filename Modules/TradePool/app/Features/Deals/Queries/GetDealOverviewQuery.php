<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\Deal;

class GetDealOverviewQuery implements QueryInterface
{
    public function __construct(public readonly Deal $deal) {}
}

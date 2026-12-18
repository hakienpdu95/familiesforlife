<?php

namespace Modules\TradePool\Features\Reports\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Features\Reports\Data\ReportFilters;

class BuildTradeReportQuery implements QueryInterface
{
    public function __construct(public readonly ReportFilters $filters) {}
}

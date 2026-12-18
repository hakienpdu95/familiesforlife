<?php

namespace Modules\TradePool\Features\Reports\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\Reports\Data\ReportFilters;

class LogReportExportAction
{
    use AsAction;

    public function handle(array $report, ReportFilters $filters, string $format): void
    {
        activity('trade_pool')
            ->event('exported')
            ->withProperties([
                'report' => 'trade_pool_b2g',
                'format' => $format,
                'filters' => $filters->toQuery(),
                'public_reference_buyers' => collect($report['buyerGroups'])->where('public', true)->pluck('label')->all(),
            ])
            ->log('exported');
    }
}

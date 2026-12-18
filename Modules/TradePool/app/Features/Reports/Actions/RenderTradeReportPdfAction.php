<?php

namespace Modules\TradePool\Features\Reports\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\Reports\Data\ReportFilters;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class RenderTradeReportPdfAction
{
    use AsAction;

    public function handle(array $report, ReportFilters $filters, array $labels): PdfBuilder
    {
        LogReportExportAction::make()->handle($report, $filters, 'pdf');

        return Pdf::view('tradepool::reports.pdf', ['report' => $report, 'labels' => $labels])
            ->format('a4')
            ->margins(14, 12, 16, 12)
            ->name('trade-pool-report_'.$filters->from->format('Ymd').'-'.$filters->to->format('Ymd').'.pdf')
            ->download();
    }
}

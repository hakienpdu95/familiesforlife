<?php

namespace Modules\TradePool\Features\Reports\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\TradePool\Enums\BuyerType;
use Modules\TradePool\Features\Reports\Actions\ExportTradeReportAction;
use Modules\TradePool\Features\Reports\Actions\RenderTradeReportPdfAction;
use Modules\TradePool\Features\Reports\Data\ReportFilters;
use Modules\TradePool\Features\Reports\Http\Requests\TradeReportRequest;
use Modules\TradePool\Features\Reports\Queries\BuildTradeReportHandler;
use Modules\TradePool\Features\Reports\Queries\BuildTradeReportQuery;
use Spatie\LaravelPdf\PdfBuilder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportAdminController extends Controller
{
    public function index(TradeReportRequest $request, BuildTradeReportHandler $handler): View
    {
        $filters = $request->filters();

        return view('tradepool::admin.reports.index', [
            'report' => $handler->handle(new BuildTradeReportQuery($filters)),
            'filters' => $filters,
            'showFee' => Gate::allows('trade-pool.view-prices'),
            'labels' => $this->labels($filters),
            'provinces' => Province::where('is_active', true)->orderBy('name')->pluck('name', 'province_code')->all(),
            'campaigns' => CampaignActivity::query()->orderByDesc('starts_on')->limit(300)->get(['id', 'title', 'starts_on'])
                ->mapWithKeys(fn (CampaignActivity $a) => [$a->id => trim(($a->starts_on ? format_date($a->starts_on).' · ' : '').$a->title)])->all(),
            'buyerTypes' => BuyerType::options(),
        ]);
    }

    public function export(TradeReportRequest $request, BuildTradeReportHandler $handler, ExportTradeReportAction $action): StreamedResponse
    {
        $filters = $request->filters();

        return $action->handle($handler->handle(new BuildTradeReportQuery($filters)), $filters);
    }

    public function pdf(TradeReportRequest $request, BuildTradeReportHandler $handler, RenderTradeReportPdfAction $action): PdfBuilder
    {
        $filters = $request->filters();

        return $action->handle($handler->handle(new BuildTradeReportQuery($filters)), $filters, $this->labels($filters));
    }

    /** @return array<string, string> */
    private function labels(ReportFilters $filters): array
    {
        return array_filter([
            __('Kỳ báo cáo') => format_date($filters->from).' – '.format_date($filters->to),
            __('Tỉnh/thành của cơ sở') => $filters->provinceCode ? Province::where('province_code', $filters->provinceCode)->value('name') : null,
            __('Sự kiện xúc tiến') => $filters->campaignActivityId ? CampaignActivity::whereKey($filters->campaignActivityId)->value('title') : null,
            __('Loại bên mua') => $filters->buyerType ? BuyerType::from($filters->buyerType)->label() : null,
        ]);
    }
}

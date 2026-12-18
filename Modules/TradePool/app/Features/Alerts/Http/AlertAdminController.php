<?php

namespace Modules\TradePool\Features\Alerts\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Features\Alerts\Actions\AcknowledgeAlertAction;
use Modules\TradePool\Models\TradeAlert;

class AlertAdminController extends Controller
{
    public function index(): View
    {
        return view('tradepool::admin.alerts.index', [
            'types' => AlertType::options(),
            'severities' => AlertSeverity::options(),
            'states' => [
                'unacknowledged' => __('Chưa nhận xử lý'),
                'acknowledged' => __('Đã nhận, chưa hết'),
                'resolved' => __('Đã tự đóng'),
                'all' => __('Tất cả'),
            ],
            'counts' => TradeAlert::query()->open()->selectRaw('type, COUNT(*) as cnt')->groupBy('type')->pluck('cnt', 'type')->all(),
        ]);
    }

    public function acknowledge(TradeAlert $alert, AcknowledgeAlertAction $action): JsonResponse
    {
        $action->handle($alert);

        return response()->json(['ok' => true, 'open' => TradeAlert::pendingCount()]);
    }
}

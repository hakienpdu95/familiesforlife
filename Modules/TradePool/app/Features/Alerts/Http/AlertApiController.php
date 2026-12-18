<?php

namespace Modules\TradePool\Features\Alerts\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Features\Alerts\Http\Resources\AlertResource;
use Modules\TradePool\Features\Alerts\Queries\ListAlertsHandler;
use Modules\TradePool\Features\Alerts\Queries\ListAlertsQuery;

class AlertApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListAlertsHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', Rule::enum(AlertType::class)],
            'severity' => ['nullable', Rule::enum(AlertSeverity::class)],
            'state' => ['nullable', Rule::in(ListAlertsHandler::STATES)],
        ]);
        $p = $this->tabulatorParams($request, 'last_detected_at');

        return $this->tabulatorResponse($handler->handle(new ListAlertsQuery(
            search: $validated['search'] ?? null,
            type: $validated['type'] ?? null,
            severity: $validated['severity'] ?? null,
            state: $validated['state'] ?? null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), AlertResource::class);
    }
}

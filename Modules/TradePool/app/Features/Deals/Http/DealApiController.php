<?php

namespace Modules\TradePool\Features\Deals\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\DealStatus;
use Modules\TradePool\Features\Deals\Http\Resources\DealListResource;
use Modules\TradePool\Features\Deals\Queries\ListDealsForAdminHandler;
use Modules\TradePool\Features\Deals\Queries\ListDealsForAdminQuery;

class DealApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListDealsForAdminHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::enum(DealStatus::class)],
            'owner_id' => ['nullable', 'integer'],
        ]);
        $p = $this->tabulatorParams($request, 'updated_at');

        return $this->tabulatorResponse($handler->handle(new ListDealsForAdminQuery(
            search: $validated['search'] ?? null,
            status: $validated['status'] ?? null,
            ownerId: isset($validated['owner_id']) ? (int) $validated['owner_id'] : null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), DealListResource::class);
    }
}

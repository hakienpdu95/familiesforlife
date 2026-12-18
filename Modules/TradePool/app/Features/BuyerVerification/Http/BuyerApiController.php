<?php

namespace Modules\TradePool\Features\BuyerVerification\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Enums\BuyerType;
use Modules\TradePool\Features\BuyerVerification\Http\Resources\BuyerListResource;
use Modules\TradePool\Features\BuyerVerification\Queries\ListBuyersForAdminHandler;
use Modules\TradePool\Features\BuyerVerification\Queries\ListBuyersForAdminQuery;

class BuyerApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListBuyersForAdminHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::enum(BuyerStatus::class)],
            'buyer_type' => ['nullable', Rule::enum(BuyerType::class)],
        ]);
        $p = $this->tabulatorParams($request, 'created_at');

        return $this->tabulatorResponse($handler->handle(new ListBuyersForAdminQuery(
            search: $validated['search'] ?? null,
            status: $validated['status'] ?? null,
            buyerType: $validated['buyer_type'] ?? null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), BuyerListResource::class);
    }
}

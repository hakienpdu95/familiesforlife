<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Features\SupplyHeadroom\Http\Resources\HeadroomBoardResource;
use Modules\TradePool\Features\SupplyHeadroom\Queries\ListHeadroomBoardHandler;
use Modules\TradePool\Features\SupplyHeadroom\Queries\ListHeadroomBoardQuery;

class HeadroomApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListHeadroomBoardHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'state' => ['nullable', Rule::enum(HeadroomState::class)],
            'province_code' => ['nullable', 'string', 'size:2'],
            'category_id' => ['nullable', 'integer'],
            'include_unlisted' => ['nullable', 'boolean'],
        ]);
        $p = $this->tabulatorParams($request, 'ocop_subject_id');

        return $this->tabulatorResponse($handler->handle(new ListHeadroomBoardQuery(
            search: $validated['search'] ?? null,
            state: $validated['state'] ?? null,
            provinceCode: $validated['province_code'] ?? null,
            categoryId: isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            listedOnly: ! ($validated['include_unlisted'] ?? false),
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), HeadroomBoardResource::class);
    }
}

<?php

namespace Modules\TradePool\Features\Quotes\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Features\Quotes\Http\Resources\QuotableProductResource;
use Modules\TradePool\Features\Quotes\Http\Resources\QuoteListResource;
use Modules\TradePool\Features\Quotes\Queries\ListQuotableProductsHandler;
use Modules\TradePool\Features\Quotes\Queries\ListQuotableProductsQuery;
use Modules\TradePool\Features\Quotes\Queries\ListQuotesForAdminHandler;
use Modules\TradePool\Features\Quotes\Queries\ListQuotesForAdminQuery;

class QuoteApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListQuotesForAdminHandler $handler): JsonResponse
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:200']]);
        $p = $this->tabulatorParams($request, 'created_at');

        return $this->tabulatorResponse($handler->handle(new ListQuotesForAdminQuery(
            search: $validated['search'] ?? null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), QuoteListResource::class);
    }

    public function quotable(Request $request, ListQuotableProductsHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'data' => QuotableProductResource::collection($handler->handle(new ListQuotableProductsQuery(
                search: $validated['search'] ?? null,
                categoryId: isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            ))),
        ]);
    }
}

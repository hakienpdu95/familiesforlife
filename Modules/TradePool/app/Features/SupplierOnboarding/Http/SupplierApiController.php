<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Features\SupplierOnboarding\Http\Resources\EnrollableSubjectResource;
use Modules\TradePool\Features\SupplierOnboarding\Http\Resources\SupplierListResource;
use Modules\TradePool\Features\SupplierOnboarding\Queries\ListSuppliersForAdminHandler;
use Modules\TradePool\Features\SupplierOnboarding\Queries\ListSuppliersForAdminQuery;
use Modules\TradePool\Features\SupplierOnboarding\Queries\SearchEnrollableSubjectsHandler;
use Modules\TradePool\Features\SupplierOnboarding\Queries\SearchEnrollableSubjectsQuery;

class SupplierApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListSuppliersForAdminHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'eligibility' => ['nullable', Rule::enum(SupplierEligibility::class)],
            'province_code' => ['nullable', 'string', 'size:2'],
        ]);
        $p = $this->tabulatorParams($request, 'updated_at');

        return $this->tabulatorResponse($handler->handle(new ListSuppliersForAdminQuery(
            search: $validated['search'] ?? null,
            eligibility: $validated['eligibility'] ?? null,
            provinceCode: $validated['province_code'] ?? null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $p['sortDir'],
            perPage: $p['size'],
        )), SupplierListResource::class);
    }

    public function enrollable(Request $request, SearchEnrollableSubjectsHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'province_code' => ['nullable', 'string', 'size:2'],
        ]);

        return response()->json([
            'data' => EnrollableSubjectResource::collection($handler->handle(new SearchEnrollableSubjectsQuery(
                $validated['search'] ?? null,
                $validated['province_code'] ?? null,
                100,
            ))),
        ]);
    }
}

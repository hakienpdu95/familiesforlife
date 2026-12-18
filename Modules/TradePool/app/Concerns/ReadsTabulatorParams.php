<?php

namespace Modules\TradePool\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

trait ReadsTabulatorParams
{
    /** @return array{page: int, size: int, sortField: string, sortDir: string} */
    protected function tabulatorParams(Request $request, string $defaultSort): array
    {
        $sort = $request->input('sort.0');

        return [
            'page' => max(1, (int) $request->input('page', 1)),
            'size' => min(100, max(5, (int) $request->input('size', 20))),
            'sortField' => is_array($sort) ? (string) ($sort['field'] ?? $defaultSort) : $defaultSort,
            'sortDir' => is_array($sort) && ($sort['dir'] ?? '') === 'asc' ? 'asc' : 'desc',
        ];
    }

    /** @param class-string<JsonResource> $resource */
    protected function tabulatorResponse(LengthAwarePaginator $paginator, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection($paginator->items()),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }
}

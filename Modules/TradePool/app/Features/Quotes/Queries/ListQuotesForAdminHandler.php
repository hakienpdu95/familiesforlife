<?php

namespace Modules\TradePool\Features\Quotes\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\TradePool\Models\TradeQuote;

class ListQuotesForAdminHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['code', 'total_amount', 'valid_until', 'created_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'created_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return TradeQuote::query()
            ->with(['buyerProfile:id,uuid,organization_name', 'createdBy:id,name'])
            ->when($query->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$query->search}%")
                ->orWhereHas('buyerProfile', fn ($b) => $b->where('organization_name', 'like', "%{$query->search}%"))))
            ->orderBy($sortField, $sortDir)
            ->orderByDesc('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

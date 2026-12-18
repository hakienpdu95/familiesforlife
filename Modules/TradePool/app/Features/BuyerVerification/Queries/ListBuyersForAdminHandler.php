<?php

namespace Modules\TradePool\Features\BuyerVerification\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\TradePool\Models\BuyerProfile;

class ListBuyersForAdminHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['organization_name', 'buyer_type', 'status', 'quotes_count', 'created_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'created_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return BuyerProfile::query()
            ->withCount('quotes')
            ->when($query->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('organization_name', 'like', "%{$query->search}%")
                ->orWhere('contact_name', 'like', "%{$query->search}%")
                ->orWhere('phone', 'like', "%{$query->search}%")))
            ->when($query->status, fn ($q) => $q->where('status', $query->status))
            ->when($query->buyerType, fn ($q) => $q->where('buyer_type', $query->buyerType))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy($sortField, $sortDir)
            ->orderByDesc('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

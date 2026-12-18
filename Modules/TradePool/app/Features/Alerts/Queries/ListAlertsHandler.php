<?php

namespace Modules\TradePool\Features\Alerts\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\TradePool\Models\TradeAlert;

class ListAlertsHandler implements QueryHandlerInterface
{
    public const STATES = ['open', 'unacknowledged', 'acknowledged', 'resolved', 'all'];

    private const SORTABLE = ['last_detected_at', 'first_detected_at', 'type', 'severity', 'resolved_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'last_detected_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return TradeAlert::query()
            ->with('acknowledgedBy:id,name')
            ->when(($query->state ?? 'open') === 'open', fn ($q) => $q->whereNull('resolved_at'))
            ->when($query->state === 'unacknowledged', fn ($q) => $q->whereNull('resolved_at')->whereNull('acknowledged_at'))
            ->when($query->state === 'acknowledged', fn ($q) => $q->whereNull('resolved_at')->whereNotNull('acknowledged_at'))
            ->when($query->state === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->when($query->type, fn ($q) => $q->where('type', $query->type))
            ->when($query->severity, fn ($q) => $q->where('severity', $query->severity))
            ->when($query->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$query->search}%")->orWhere('body', 'like', "%{$query->search}%")))
            ->orderByRaw('CASE WHEN resolved_at IS NULL AND acknowledged_at IS NULL THEN 0 WHEN resolved_at IS NULL THEN 1 ELSE 2 END')
            ->orderByRaw("CASE WHEN severity = 'error' THEN 0 ELSE 1 END")
            ->orderBy($sortField, $sortDir)
            ->orderByDesc('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

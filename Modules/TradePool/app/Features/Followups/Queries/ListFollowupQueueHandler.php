<?php

namespace Modules\TradePool\Features\Followups\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Models\DealFollowup;

class ListFollowupQueueHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['due_on', 'status', 'checkpoint', 'sent_at', 'answered_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'due_on';
        $sortDir = $query->sortDir === 'desc' ? 'desc' : 'asc';

        return DealFollowup::query()
            ->with(['dealItem:id,uuid,deal_id,snapshot,stage,first_trial_order_on', 'dealItem.deal:id,uuid,code,buyer_profile_id', 'dealItem.deal.buyerProfile:id,organization_name,phone,contact_name'])
            ->when($query->status === null, fn ($q) => $q
                ->where(fn ($w) => $w
                    ->whereIn('status', [FollowupStatus::SENT, FollowupStatus::OVERDUE])
                    ->orWhere(fn ($s) => $s->where('status', FollowupStatus::SCHEDULED)->whereDate('due_on', '<=', now()->addDays(7)->toDateString()))))
            ->when($query->status !== null && $query->status !== 'all', fn ($q) => $q->where('status', $query->status))
            ->when($query->checkpoint, fn ($q) => $q->where('checkpoint', $query->checkpoint))
            ->when($query->search, fn ($q) => $q->whereHas('dealItem', fn ($i) => $i
                ->where('snapshot->product_name', 'like', "%{$query->search}%")
                ->orWhereHas('deal', fn ($d) => $d->where('code', 'like', "%{$query->search}%")
                    ->orWhereHas('buyerProfile', fn ($b) => $b->where('organization_name', 'like', "%{$query->search}%")))))
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 0 WHEN status = 'sent' THEN 1 ELSE 2 END")
            ->orderBy($sortField, $sortDir)
            ->orderBy('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealItem;

class ListDealsForAdminHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['code', 'buyer_name', 'status', 'active_items_count', 'created_at', 'updated_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'updated_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return Deal::query()
            ->with(['buyerProfile:id,organization_name,buyer_type', 'owner:id,name'])
            ->addSelect(['buyer_name' => BuyerProfile::select('organization_name')->whereColumn('buyer_profiles.id', 'deals.buyer_profile_id')])
            ->addSelect(['attention_count' => DealFollowup::selectRaw('count(*)')
                ->join('deal_items', 'deal_items.id', '=', 'deal_followups.deal_item_id')
                ->whereColumn('deal_items.deal_id', 'deals.id')
                ->where('deal_followups.status', FollowupStatus::OVERDUE)])
            ->withCount([
                'items',
                'items as active_items_count' => fn ($q) => $q->whereNotIn('stage', [DealStage::DROPPED, DealStage::REPLACED]),
            ])
            ->when($query->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$query->search}%")
                ->orWhereHas('buyerProfile', fn ($b) => $b->where('organization_name', 'like', "%{$query->search}%"))
                ->orWhereIn('id', DealItem::select('deal_id')->where('snapshot->product_name', 'like', "%{$query->search}%"))))
            ->when($query->status, fn ($q) => $q->where('status', $query->status))
            ->when($query->ownerId, fn ($q) => $q->where('owner_id', $query->ownerId))
            ->orderBy($sortField, $sortDir)
            ->orderByDesc('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

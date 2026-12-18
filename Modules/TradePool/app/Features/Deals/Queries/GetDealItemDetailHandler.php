<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Support\DealMetrics;

class GetDealItemDetailHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ListDealableProductsHandler $products) {}

    /** @return array<string, mixed> */
    public function handle(QueryInterface $query): array
    {
        $item = $query->item->load([
            'deal.buyerProfile', 'deal.owner:id,name',
            'milestones.confirmations.user:id,name', 'milestones.media', 'milestones.recordedBy:id,name',
            'followups.answeredBy:id,name',
            'replacedBy:id,uuid,snapshot,stage', 'replaces:id,uuid,snapshot,stage,replaced_by_item_id',
        ]);

        $links = TradeAccessLink::query()
            ->where(fn ($q) => $q
                ->whereIn('deal_milestone_id', $item->milestones->pluck('id'))
                ->orWhereIn('deal_followup_id', $item->followups->pluck('id')))
            ->active()
            ->get()
            ->groupBy(fn (TradeAccessLink $link) => ($link->deal_milestone_id ? 'm'.$link->deal_milestone_id : 'f'.$link->deal_followup_id).':'.$link->party->value);

        $supplier = TradeSupplierProfile::where('ocop_subject_id', $item->ocop_subject_id)->first();

        return [
            'item' => $item,
            'deal' => $item->deal,
            'supplier' => $supplier,
            'activeLinks' => $links->map->first(),
            'metrics' => DealMetrics::summarize(collect([$item])),
            'productOptions' => $item->isActive()
                ? $this->products->handle(new ListDealableProductsQuery($item->deal->activeItems()->pluck('ocop_product_id')->all()))
                : [],
        ];
    }
}

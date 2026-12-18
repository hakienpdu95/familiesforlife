<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Support\DealMetrics;

class GetDealOverviewHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ListDealableProductsHandler $products) {}

    /** @return array<string, mixed> */
    public function handle(QueryInterface $query): array
    {
        $deal = $query->deal->load([
            'buyerProfile', 'owner:id,name', 'quote:id,uuid,code', 'campaignActivity:id,title,starts_on',
            'items' => fn ($q) => $q->orderBy('id'),
            'items.milestones', 'items.followups', 'items.replacedBy:id,uuid,snapshot',
        ]);

        $deal->items->each->setRelation('deal', $deal);

        $activeProductIds = $deal->items->filter->isActive()->pluck('ocop_product_id')->all();

        return [
            'deal' => $deal,
            'metrics' => DealMetrics::summarize($deal->items),
            'productOptions' => $this->products->handle(new ListDealableProductsQuery($activeProductIds)),
        ];
    }
}

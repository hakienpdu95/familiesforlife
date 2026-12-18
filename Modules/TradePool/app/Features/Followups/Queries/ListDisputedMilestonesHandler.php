<?php

namespace Modules\TradePool\Features\Followups\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Models\DealMilestone;

class ListDisputedMilestonesHandler implements QueryHandlerInterface
{
    /** @return Collection<int, array<string, mixed>> */
    public function handle(QueryInterface $query): Collection
    {
        return DealMilestone::query()
            ->where('trust_level', TrustLevel::DISPUTED)
            ->with(['dealItem:id,uuid,deal_id,snapshot', 'dealItem.deal:id,code', 'confirmations'])
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(fn (DealMilestone $m) => [
                'deal_code' => $m->dealItem->deal->code,
                'product_name' => $m->dealItem->productName(),
                'type_label' => $m->type->label(),
                'occurred_on' => format_date($m->occurred_on),
                'parties' => $m->confirmations->where('decision', ConfirmationDecision::DISPUTED)->map(fn ($c) => $c->party->label())->implode(', '),
                'comment' => $m->confirmations->where('decision', ConfirmationDecision::DISPUTED)->pluck('comment')->filter()->implode(' · '),
                'url' => route('backend.trade-pool.deal-items.show', $m->dealItem).'#milestone-'.$m->uuid,
            ]);
    }
}

<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DealStatus;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\DealItem;

class RefreshDealStatusAction
{
    use AsAction;

    public function handle(Deal $deal): Deal
    {
        $stages = $deal->items()->get(['id', 'stage'])->map(fn (DealItem $item) => $item->stage);
        $active = $stages->reject(fn (DealStage $stage) => $stage->isClosed());

        $status = match (true) {
            $stages->isEmpty() => DealStatus::PROPOSED,
            $active->isEmpty() => DealStatus::LOST,
            default => DealStatus::fromStage($active->sortByDesc(fn (DealStage $stage) => $stage->rank())->first()),
        };

        if ($deal->status !== $status) {
            $deal->forceFill(['status' => $status])->save();
        }

        return $deal;
    }
}

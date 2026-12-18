<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\Deals\Data\DealData;
use Modules\TradePool\Models\Deal;

class UpdateDealAction
{
    use AsAction;

    public function handle(Deal $deal, DealData $data): Deal
    {
        $deal->fill([...$data->toArray(), 'updated_by' => auth()->id()])->save();

        return $deal;
    }
}

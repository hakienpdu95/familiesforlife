<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\Deals\Data\DealItemData;
use Modules\TradePool\Models\DealItem;

class UpdateDealItemAction
{
    use AsAction;

    public function handle(DealItem $item, DealItemData $data): DealItem
    {
        $item->fill([...$data->toArray(), 'updated_by' => auth()->id()])->save();

        return $item;
    }
}

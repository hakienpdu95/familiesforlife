<?php

namespace Modules\TradePool\Features\BuyerVerification\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\BuyerVerification\Data\BuyerProfileData;
use Modules\TradePool\Models\BuyerProfile;

class UpdateBuyerProfileAction
{
    use AsAction;

    public function handle(BuyerProfile $buyer, BuyerProfileData $data): BuyerProfile
    {
        $buyer->update([...$data->toArray(), 'updated_by' => auth()->id()]);

        return $buyer;
    }
}

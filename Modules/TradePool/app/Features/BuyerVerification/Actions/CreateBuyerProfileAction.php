<?php

namespace Modules\TradePool\Features\BuyerVerification\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Features\BuyerVerification\Data\BuyerProfileData;
use Modules\TradePool\Models\BuyerProfile;

class CreateBuyerProfileAction
{
    use AsAction;

    public function handle(BuyerProfileData $data, ?int $userId = null): BuyerProfile
    {
        return BuyerProfile::create([
            ...$data->toArray(),
            'user_id' => $userId,
            'status' => BuyerStatus::PENDING,
            'created_by' => auth()->id(),
        ]);
    }
}

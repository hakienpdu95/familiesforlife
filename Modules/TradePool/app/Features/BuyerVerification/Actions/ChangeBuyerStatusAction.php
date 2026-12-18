<?php

namespace Modules\TradePool\Features\BuyerVerification\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Models\BuyerProfile;

class ChangeBuyerStatusAction
{
    use AsAction;

    public function handle(BuyerProfile $buyer, BuyerStatus $status, ?string $reason = null): BuyerProfile
    {
        $reason = filled($reason) ? trim($reason) : null;

        if (in_array($status, [BuyerStatus::REJECTED, BuyerStatus::SUSPENDED], true) && $reason === null) {
            throw ValidationException::withMessages(['reason' => __('Vui lòng nhập lý do.')]);
        }

        $attributes = ['status' => $status, 'updated_by' => auth()->id(), 'rejection_reason' => $reason];

        if ($status === BuyerStatus::VERIFIED) {
            $attributes += ['verified_by' => auth()->id(), 'verified_at' => now()];
        }

        $buyer->update($attributes);

        return $buyer;
    }
}

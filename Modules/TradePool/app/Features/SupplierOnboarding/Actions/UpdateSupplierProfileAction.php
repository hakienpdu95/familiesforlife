<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\SupplierOnboarding\Data\SupplierProfileData;
use Modules\TradePool\Models\TradeSupplierProfile;

class UpdateSupplierProfileAction
{
    use AsAction;

    public function handle(TradeSupplierProfile $profile, SupplierProfileData $data): TradeSupplierProfile
    {
        $profile->update([
            ...$data->toArray(),
            'updated_by' => auth()->id(),
        ]);

        return $profile;
    }
}

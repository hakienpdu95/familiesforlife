<?php

namespace Modules\TradePool\Features\BuyerVerification\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\BuyerProfile;

class SetPublicReferenceConsentAction
{
    use AsAction;

    public function handle(BuyerProfile $buyer, bool $allow, ?string $note = null): BuyerProfile
    {
        $note = filled($note) ? trim($note) : null;

        if ($allow && $note === null) {
            throw ValidationException::withMessages(['public_reference_note' => __('Ghi rõ căn cứ đồng ý (email, biên bản…).')]);
        }

        $buyer->update([
            'allow_public_reference' => $allow,
            'public_reference_consented_at' => $allow ? now() : null,
            'public_reference_recorded_by' => auth()->id(),
            'public_reference_note' => $note,
            'updated_by' => auth()->id(),
        ]);

        return $buyer;
    }
}

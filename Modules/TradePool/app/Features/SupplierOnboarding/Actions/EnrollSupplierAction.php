<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\TradeSupplierProfile;

class EnrollSupplierAction
{
    use AsAction;

    public function handle(OcopSubject $subject): TradeSupplierProfile
    {
        if (TradeSupplierProfile::withTrashed()->where('ocop_subject_id', $subject->id)->exists()) {
            throw ValidationException::withMessages(['ocop_subject_id' => __('Cơ sở này đã có hồ sơ B2B.')]);
        }

        return TradeSupplierProfile::create([
            'ocop_subject_id' => $subject->id,
            'eligibility' => SupplierEligibility::PENDING,
            'contact_name' => $subject->legal_representative ?: $subject->name,
            'contact_phone' => (string) $subject->hotline,
            'contact_email' => $subject->email,
            'created_by' => auth()->id(),
        ]);
    }
}

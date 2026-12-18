<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\TradeSupplierProfile;

class ChangeSupplierEligibilityAction
{
    use AsAction;

    public function __construct(private readonly CheckSupplierEligibilityAction $check) {}

    public function handle(TradeSupplierProfile $profile, SupplierEligibility $target, ?string $reason = null): TradeSupplierProfile
    {
        $reason = filled($reason) ? trim($reason) : null;
        $attributes = ['eligibility' => $target, 'updated_by' => auth()->id()];

        if ($target === SupplierEligibility::ELIGIBLE) {
            $passed = CheckSupplierEligibilityAction::allPassed($this->check->handle($profile));

            if (! $passed && $reason === null) {
                throw ValidationException::withMessages([
                    'reason' => __('Cơ sở chưa đạt đủ tiêu chí. Nhập lý do nếu vẫn duyệt vào Pool.'),
                ]);
            }

            $attributes += [
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'eligibility_override_reason' => $passed ? null : $reason,
            ];
        } else {
            if (in_array($target, [SupplierEligibility::SUSPENDED, SupplierEligibility::REJECTED], true) && $reason === null) {
                throw ValidationException::withMessages(['reason' => __('Vui lòng nhập lý do.')]);
            }

            $attributes['eligibility_override_reason'] = $reason;
        }

        $profile->update($attributes);

        return $profile;
    }
}

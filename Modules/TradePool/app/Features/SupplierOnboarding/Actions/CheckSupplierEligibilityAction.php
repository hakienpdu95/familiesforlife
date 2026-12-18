<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\RecognitionKind;
use Modules\TradePool\Models\TradeRecognition;
use Modules\TradePool\Models\TradeSupplierProfile;

class CheckSupplierEligibilityAction
{
    use AsAction;

    /** @return array<string, array{passed: bool, label: string, detail: string}> */
    public function handle(TradeSupplierProfile $profile): array
    {
        $subject = $profile->ocopSubject;
        $minStar = (int) config('tradepool.min_ocop_star', 3);

        $star = max((int) $subject->ocop_star, (int) $subject->products()->max('star_rating'));
        $ocopValid = $star >= $minStar && ($subject->ocop_cert_expiry === null || $subject->ocop_cert_expiry->endOfDay()->isFuture());

        $cnnt = TradeRecognition::query()
            ->where('ocop_subject_id', $subject->id)
            ->where('kind', RecognitionKind::CNNT_TYPICAL)
            ->inForce()
            ->whereHas('media', fn ($q) => $q->where('collection_name', TradeRecognition::CERTIFICATE_COLLECTION))
            ->exists();

        $foodSafetyRequired = (bool) $subject->is_food_business;
        $foodSafetyValid = ! $foodSafetyRequired
            || ($profile->food_safety_cert_expiry !== null && $profile->food_safety_cert_expiry->endOfDay()->isFuture());

        return [
            'recognition' => [
                'passed' => $ocopValid || $cnnt,
                'label' => __('OCOP từ :star sao còn hạn hoặc CNNT tiêu biểu còn hiệu lực', ['star' => $minStar]),
                'detail' => $ocopValid
                    ? __('OCOP :star sao', ['star' => $star])
                    : ($cnnt ? __('Có công nhận CNNT tiêu biểu kèm chứng nhận') : __('Chưa có căn cứ hợp lệ')),
            ],
            'food_safety' => [
                'passed' => $foodSafetyValid,
                'label' => __('Giấy chứng nhận ATTP còn hạn (cơ sở thực phẩm)'),
                'detail' => $foodSafetyRequired
                    ? ($foodSafetyValid ? __('Còn hạn đến :date', ['date' => format_date($profile->food_safety_cert_expiry)]) : __('Thiếu hoặc đã hết hạn'))
                    : __('Không áp dụng'),
            ],
            'einvoice' => [
                'passed' => $profile->can_issue_einvoice,
                'label' => __('Xuất được hoá đơn điện tử'),
                'detail' => $profile->can_issue_einvoice ? __('Có') : __('Chưa xác nhận'),
            ],
        ];
    }

    public static function allPassed(array $checks): bool
    {
        return collect($checks)->every(fn (array $check) => $check['passed']);
    }
}

<?php

namespace Modules\TradePool\Features\Alerts\Detectors;

use Illuminate\Support\Carbon;
use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\TradeSupplierProfile;

class CertExpiryDetector implements AlertDetector
{
    public function type(): AlertType
    {
        return AlertType::CERT_EXPIRY;
    }

    public function detect(): iterable
    {
        $horizon = now()->addDays((int) config('tradepool.cert_expiry_warning_days', 60))->endOfDay();

        $profiles = TradeSupplierProfile::query()
            ->where('eligibility', SupplierEligibility::ELIGIBLE)
            ->where(fn ($q) => $q
                ->where('food_safety_cert_expiry', '<=', $horizon)
                ->orWhereHas('ocopSubject', fn ($s) => $s->where('ocop_cert_expiry', '<=', $horizon)))
            ->with('ocopSubject:id,uuid,name,ocop_cert_expiry')
            ->get();

        if ($profiles->isEmpty()) {
            return [];
        }

        $activeDeals = DealItem::query()
            ->whereIn('ocop_subject_id', $profiles->pluck('ocop_subject_id'))
            ->whereNotIn('stage', [DealStage::DROPPED->value, DealStage::REPLACED->value])
            ->selectRaw('ocop_subject_id, COUNT(*) as cnt')
            ->groupBy('ocop_subject_id')
            ->pluck('cnt', 'ocop_subject_id');

        $candidates = [];

        foreach ($profiles as $profile) {
            $certs = [
                'ocop' => [__('Chứng nhận OCOP'), $profile->ocopSubject?->ocop_cert_expiry],
                'food_safety' => [__('Giấy chứng nhận ATTP'), $profile->food_safety_cert_expiry],
            ];

            foreach ($certs as $kind => [$label, $expiry]) {
                if ($expiry === null || $expiry->gt($horizon)) {
                    continue;
                }

                $candidates[] = $this->candidate($profile, $kind, $label, $expiry, (int) ($activeDeals[$profile->ocop_subject_id] ?? 0));
            }
        }

        return $candidates;
    }

    private function candidate(TradeSupplierProfile $profile, string $kind, string $label, Carbon $expiry, int $activeItems): AlertCandidate
    {
        $days = (int) now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false);
        $critical = $days < 0 || ($activeItems > 0 && $days <= (int) config('tradepool.alerts.cert_critical_days', 14));

        return new AlertCandidate(
            fingerprint: 'cert_expiry:'.$kind.':'.$profile->ocop_subject_id.':'.$expiry->toDateString(),
            type: AlertType::CERT_EXPIRY,
            severity: $critical ? AlertSeverity::ERROR : AlertSeverity::WARNING,
            title: $days < 0
                ? __(':cert của :supplier đã hết hạn', ['cert' => $label, 'supplier' => (string) $profile->ocopSubject?->name])
                : __(':cert của :supplier hết hạn sau :days ngày', ['cert' => $label, 'supplier' => (string) $profile->ocopSubject?->name, 'days' => $days]),
            body: __('Hạn :date · :count hạng mục thương vụ đang mở', ['date' => format_date($expiry), 'count' => $activeItems]),
            url: route('backend.trade-pool.suppliers.show', $profile),
            payload: ['cert' => $kind, 'expires_on' => $expiry->toDateString(), 'days_left' => $days, 'active_items' => $activeItems],
            ocopSubjectId: $profile->ocop_subject_id,
        );
    }
}

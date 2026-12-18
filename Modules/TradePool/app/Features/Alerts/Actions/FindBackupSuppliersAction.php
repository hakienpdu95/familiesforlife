<?php

namespace Modules\TradePool\Features\Alerts\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Support\HeadroomStateResolver;

class FindBackupSuppliersAction
{
    use AsAction;

    /**
     * @param  array<int, int>  $categoryIds
     * @return array<int, array<int, array{product_uuid: string, product: string, subject_id: int, supplier: string, state: string, score: float|null}>>
     */
    public function forCategories(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $scores = TradeSupplierProfile::query()
            ->where('eligibility', SupplierEligibility::ELIGIBLE)
            ->pluck('reliability_score', 'ocop_subject_id');

        $grouped = [];

        TradeProductProfile::query()
            ->where('is_listed', true)
            ->whereIn('ocop_subject_id', $scores->keys())
            ->whereHas('ocopProduct', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->with(['ocopProduct:id,uuid,name,category_id', 'ocopSubject:id,name', 'latestHeadroom'])
            ->get()
            ->each(function (TradeProductProfile $profile) use ($scores, &$grouped) {
                $state = HeadroomStateResolver::resolve($profile->latestHeadroom);

                if (! in_array($state, [HeadroomState::AVAILABLE, HeadroomState::LOW], true)) {
                    return;
                }

                $score = $scores[$profile->ocop_subject_id];
                $grouped[$profile->ocopProduct->category_id][] = [
                    'product_uuid' => $profile->ocopProduct->uuid,
                    'product' => $profile->ocopProduct->name,
                    'subject_id' => $profile->ocop_subject_id,
                    'supplier' => (string) $profile->ocopSubject?->name,
                    'state' => $state->value,
                    'score' => $score === null ? null : (float) $score,
                ];
            });

        foreach ($grouped as &$rows) {
            usort($rows, fn ($a, $b) => [$a['state'] !== HeadroomState::AVAILABLE->value, -($a['score'] ?? -1)] <=> [$b['state'] !== HeadroomState::AVAILABLE->value, -($b['score'] ?? -1)]);
        }

        return $grouped;
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array<string, mixed>>
     */
    public function pick(array $candidates, int $excludeSubjectId): array
    {
        return collect($candidates)
            ->reject(fn (array $row) => $row['subject_id'] === $excludeSubjectId)
            ->unique('subject_id')
            ->take((int) config('tradepool.alerts.backup_suggestions', 3))
            ->map(fn (array $row) => collect($row)->except('subject_id')->all())
            ->values()
            ->all();
    }
}

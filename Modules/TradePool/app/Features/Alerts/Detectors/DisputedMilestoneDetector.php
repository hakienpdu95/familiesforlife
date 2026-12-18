<?php

namespace Modules\TradePool\Features\Alerts\Detectors;

use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;
use Modules\TradePool\Models\DealMilestone;

class DisputedMilestoneDetector implements AlertDetector
{
    public function type(): AlertType
    {
        return AlertType::MILESTONE_DISPUTED;
    }

    public function detect(): iterable
    {
        return DealMilestone::query()
            ->where('trust_level', TrustLevel::DISPUTED)
            ->whereHas('dealItem', fn ($q) => $q->whereNotIn('stage', [DealStage::DROPPED->value, DealStage::REPLACED->value]))
            ->with(['dealItem.deal:id,uuid,code'])
            ->get()
            ->map(fn (DealMilestone $milestone) => new AlertCandidate(
                fingerprint: 'milestone_disputed:'.$milestone->id,
                type: AlertType::MILESTONE_DISPUTED,
                severity: AlertSeverity::ERROR,
                title: __(':deal — mốc :type ngày :date có sai lệch', [
                    'deal' => $milestone->dealItem->deal->code,
                    'type' => $milestone->type->label(),
                    'date' => format_date($milestone->occurred_on),
                ]),
                body: __(':product (:supplier) · doanh thu của mốc chưa được tính cho tới khi đối soát xong', [
                    'product' => $milestone->dealItem->productName(),
                    'supplier' => $milestone->dealItem->subjectName(),
                ]),
                url: route('backend.trade-pool.deal-items.show', $milestone->dealItem),
                payload: ['milestone' => $milestone->uuid],
                ocopSubjectId: $milestone->dealItem->ocop_subject_id,
                dealItemId: $milestone->deal_item_id,
            ))
            ->all();
    }
}

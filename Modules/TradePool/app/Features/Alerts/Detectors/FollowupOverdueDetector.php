<?php

namespace Modules\TradePool\Features\Alerts\Detectors;

use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;
use Modules\TradePool\Models\DealFollowup;

class FollowupOverdueDetector implements AlertDetector
{
    public function type(): AlertType
    {
        return AlertType::FOLLOWUP_OVERDUE;
    }

    public function detect(): iterable
    {
        return DealFollowup::query()
            ->where('status', FollowupStatus::OVERDUE)
            ->with(['dealItem.deal:id,uuid,code'])
            ->get()
            ->map(fn (DealFollowup $followup) => new AlertCandidate(
                fingerprint: 'followup_overdue:'.$followup->id,
                type: AlertType::FOLLOWUP_OVERDUE,
                severity: AlertSeverity::WARNING,
                title: __(':deal — :checkpoint chưa có câu trả lời', ['deal' => $followup->dealItem->deal->code, 'checkpoint' => $followup->checkpoint->label()]),
                body: __(':product (:supplier) · đến hạn :date · cần gọi điện', [
                    'product' => $followup->dealItem->productName(),
                    'supplier' => $followup->dealItem->subjectName(),
                    'date' => format_date($followup->due_on),
                ]),
                url: route('backend.trade-pool.deal-items.show', $followup->dealItem),
                payload: ['checkpoint' => $followup->checkpoint->value, 'due_on' => $followup->due_on->toDateString()],
                ocopSubjectId: $followup->dealItem->ocop_subject_id,
                dealItemId: $followup->deal_item_id,
            ))
            ->all();
    }
}

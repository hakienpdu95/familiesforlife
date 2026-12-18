<?php

namespace Modules\TradePool\Features\Deals\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Models\DealFollowup;

class DealItemRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $orders = $this->milestones->where('type', MilestoneType::ORDER);
        $nextFollowup = $this->followups->first(fn (DealFollowup $f) => $f->status->isOpen());

        return [
            'product_name' => $this->productName(),
            'subject_name' => $this->subjectName(),
            'province_name' => $this->snapshot['province_name'] ?? null,
            'stage_label' => $this->stage->label(),
            'stage_badge' => $this->stage->badgeClass(),
            'is_active' => $this->isActive(),
            'agreed_unit_price' => $this->agreed_unit_price !== null ? (float) $this->agreed_unit_price : null,
            'unit' => $this->unit,
            'fee_rate' => $this->effectiveFeeRate(),
            'fee_overridden' => $this->success_fee_rate !== null,
            'orders_count' => $orders->count(),
            'ordered_total' => (float) $orders->sum('amount'),
            'first_trial_order_on' => format_date($this->first_trial_order_on),
            'next_followup' => $nextFollowup ? [
                'label' => $nextFollowup->checkpoint->label(),
                'due_on' => format_date($nextFollowup->due_on),
                'overdue' => $nextFollowup->status === FollowupStatus::OVERDUE,
            ] : null,
            'closed_note' => $this->dropped_reason?->label(),
            'shipping_batch_code' => $this->shipping_batch_code,
            'show_url' => route('backend.trade-pool.deal-items.show', $this->resource),
        ];
    }
}

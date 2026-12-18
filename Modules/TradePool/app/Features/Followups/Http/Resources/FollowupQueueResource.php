<?php

namespace Modules\TradePool\Features\Followups\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FollowupQueueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $item = $this->dealItem;
        $buyer = $item?->deal?->buyerProfile;

        return [
            'deal_code' => $item?->deal?->code,
            'product_name' => $item?->productName(),
            'buyer_name' => $buyer?->organization_name,
            'buyer_contact' => trim(($buyer?->contact_name ?? '').' · '.($buyer?->phone ?? ''), ' ·'),
            'checkpoint' => $this->checkpoint->value,
            'checkpoint_label' => $this->checkpoint->label(),
            'due_on' => format_date($this->due_on),
            'status_label' => $this->status->label(),
            'status_badge' => $this->status->badgeClass(),
            'sent_at' => format_datetime($this->sent_at),
            'answer' => $this->reordered === null ? null : ($this->reordered ? __('Đã tái đặt') : __('Chưa tái đặt: :reason', ['reason' => $this->blocker?->label() ?? '—'])),
            'item_url' => $item ? route('backend.trade-pool.deal-items.show', $item).'#followup-'.$this->uuid : null,
        ];
    }
}

<?php

namespace Modules\TradePool\Features\Deals\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DealListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'buyer_name' => $this->buyer_name,
            'buyer_type' => $this->buyerProfile?->buyer_type?->label(),
            'status_label' => $this->status->label(),
            'status_badge' => $this->status->badgeClass(),
            'active_items_count' => (int) $this->active_items_count,
            'items_count' => (int) $this->items_count,
            'attention_count' => (int) $this->attention_count,
            'owner' => $this->owner?->name,
            'created_at' => format_date($this->created_at),
            'updated_at' => format_datetime($this->updated_at),
            'show_url' => route('backend.trade-pool.deals.show', $this->resource),
        ];
    }
}

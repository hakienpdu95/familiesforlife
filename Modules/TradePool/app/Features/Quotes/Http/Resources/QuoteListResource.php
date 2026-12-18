<?php

namespace Modules\TradePool\Features\Quotes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'buyer_name' => $this->buyerProfile?->organization_name,
            'items_count' => count($this->items ?? []),
            'total_amount' => (float) $this->total_amount,
            'valid_until' => format_date($this->valid_until),
            'expired' => $this->valid_until->endOfDay()->isPast(),
            'created_by' => $this->createdBy?->name,
            'created_at' => format_datetime($this->created_at),
            'show_url' => route('backend.trade-pool.quotes.show', $this->resource),
            'pdf_url' => route('backend.trade-pool.quotes.pdf', $this->resource),
        ];
    }
}

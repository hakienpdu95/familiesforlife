<?php

namespace Modules\TradePool\Features\Quotes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotableProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'product_name' => $this->ocopProduct?->name,
            'pack_spec' => $this->pack_spec,
            'moq' => $this->moq !== null ? (float) $this->moq : null,
            'unit' => $this->unit,
            'subject_name' => $this->ocopSubject?->name,
            'province_name' => $this->ocopSubject?->province_name,
            'state_label' => $this->headroom_state->label(),
            'state_badge' => $this->headroom_state->badgeClass(),
            'tiers' => $this->currentPriceTiers->map(fn ($t) => [
                'min_qty' => (float) $t->min_qty,
                'max_qty' => $t->max_qty !== null ? (float) $t->max_qty : null,
                'unit_price' => (float) $t->unit_price,
            ])->values(),
        ];
    }
}

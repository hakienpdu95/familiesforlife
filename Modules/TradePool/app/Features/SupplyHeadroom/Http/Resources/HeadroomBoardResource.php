<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HeadroomBoardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $latest = $this->latestHeadroom;

        return [
            'id' => $this->id,
            'product_name' => $this->ocopProduct?->name,
            'subject_name' => $this->ocopSubject?->name,
            'province_name' => $this->ocopSubject?->province_name,
            'is_listed' => $this->is_listed,
            'state_label' => $this->headroom_state->label(),
            'state_badge' => $this->headroom_state->badgeClass(),
            'available_qty' => $latest?->available_qty !== null ? (float) $latest->available_qty : null,
            'monthly_capacity' => $this->monthly_capacity !== null ? (float) $this->monthly_capacity : null,
            'unit' => $this->unit,
            'season_months' => $this->season_months ?? [],
            'min_price' => $request->user()->can('trade-pool.view-prices') ? $this->currentPriceTiers->min('unit_price') : null,
            'updated_at' => $latest ? format_datetime($latest->created_at) : null,
            'quality_label' => $latest?->data_quality->label(),
            'quality_badge' => $latest?->data_quality->badgeClass(),
            'edit_url' => $this->ocopProduct ? route('backend.trade-pool.products.edit', $this->ocopProduct) : null,
        ];
    }
}

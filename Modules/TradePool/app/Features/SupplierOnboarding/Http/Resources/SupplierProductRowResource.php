<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierProductRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'name' => $this->product->name,
            'star_rating' => $this->product->star_rating,
            'declared' => $profile !== null,
            'is_listed' => (bool) $profile?->is_listed,
            'state_label' => $this->state->label(),
            'state_badge' => $this->state->badgeClass(),
            'available_qty' => $profile?->latestHeadroom?->available_qty !== null ? (float) $profile->latestHeadroom->available_qty : null,
            'unit' => $profile?->unit,
            'min_price' => $profile && $request->user()->can('trade-pool.view-prices') ? $profile->currentPriceTiers->min('unit_price') : null,
            'edit_url' => route('backend.trade-pool.products.edit', $this->product),
        ];
    }
}

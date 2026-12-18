<?php

namespace Modules\TradePool\Features\BuyerVerification\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BuyerListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_name' => $this->organization_name,
            'outlet_count' => $this->outlet_count,
            'buyer_type' => $this->buyer_type->label(),
            'contact_name' => $this->contact_name,
            'phone' => $this->phone,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_badge' => $this->status->badgeClass(),
            'allow_public_reference' => $this->allow_public_reference,
            'quotes_count' => (int) $this->quotes_count,
            'edit_url' => route('backend.trade-pool.buyers.edit', $this->resource),
        ];
    }
}

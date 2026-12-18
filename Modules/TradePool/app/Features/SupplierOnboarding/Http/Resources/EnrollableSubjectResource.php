<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollableSubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'location' => collect([$this->ward_name, $this->province_name])->filter()->implode(', '),
            'ocop_star' => $this->ocop_star,
            'products_count' => (int) $this->products_count,
        ];
    }
}

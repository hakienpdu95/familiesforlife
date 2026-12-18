<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\TradePool\Support\HeadroomStateResolver;

class SupplierListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $last = $this->last_headroom_at ? Carbon::parse($this->last_headroom_at) : null;

        return [
            'id' => $this->id,
            'subject_name' => $this->ocopSubject?->name,
            'province_name' => $this->ocopSubject?->province_name,
            'ocop_star' => $this->ocopSubject?->ocop_star,
            'eligibility' => $this->eligibility->value,
            'eligibility_label' => $this->eligibility->label(),
            'eligibility_badge' => $this->eligibility->badgeClass(),
            'listed_count' => (int) $this->listed_count,
            'last_headroom_at' => $last ? format_datetime($last) : null,
            'headroom_stale' => $last !== null && $last->lt(now()->subDays(HeadroomStateResolver::staleDays())),
            'show_url' => route('backend.trade-pool.suppliers.show', $this->resource),
        ];
    }
}

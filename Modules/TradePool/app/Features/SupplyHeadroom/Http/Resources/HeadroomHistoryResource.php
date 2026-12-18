<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HeadroomHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'created_at' => format_datetime($this->created_at),
            'availability_label' => $this->availability->label(),
            'availability_badge' => $this->availability->badgeClass(),
            'available_qty' => $this->available_qty !== null ? (float) $this->available_qty : null,
            'committed_qty' => $this->committed_qty !== null ? (float) $this->committed_qty : null,
            'valid_until' => format_date($this->valid_until),
            'source_label' => $this->source->label(),
            'quality_label' => $this->data_quality->label(),
            'quality_badge' => $this->data_quality->badgeClass(),
            'recorded_by' => $this->recordedBy?->name,
            'note' => $this->note,
        ];
    }
}

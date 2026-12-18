<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\TradePool\Models\TradeRecognition;

class RecognitionRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'kind_label' => $this->kind->label(),
            'kind_badge' => $this->kind->badgeClass(),
            'level_label' => $this->level->label(),
            'recognition_year' => $this->recognition_year,
            'decision_no' => $this->decision_no,
            'decision_date' => format_date($this->decision_date),
            'issuer' => $this->issuer,
            'scope' => $this->ocopProduct?->name ?? __('Toàn cơ sở'),
            'valid_until' => format_date($this->valid_until),
            'in_force' => $this->isInForce(),
            'files' => $this->getMedia(TradeRecognition::CERTIFICATE_COLLECTION)->map(fn ($file) => [
                'name' => $file->file_name,
                'url' => route('backend.trade-pool.recognitions.certificate', [$this->resource, $file->uuid]),
            ])->values(),
            'destroy_url' => route('backend.trade-pool.recognitions.destroy', [$request->route('supplier'), $this->resource]),
        ];
    }
}

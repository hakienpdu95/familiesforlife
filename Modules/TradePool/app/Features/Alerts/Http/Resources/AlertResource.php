<?php

namespace Modules\TradePool\Features\Alerts\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\TradePool\Enums\HeadroomState;

class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $backups = collect($this->payload['backups'] ?? [])->map(fn (array $b) => [
            'label' => $b['product'].' — '.$b['supplier'],
            'state' => HeadroomState::tryFrom($b['state'] ?? '')?->label(),
            'score' => $b['score'] === null ? null : number_format((float) $b['score'], 1),
            'url' => route('backend.trade-pool.products.edit', $b['product_uuid']),
        ])->all();

        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'type_badge' => $this->type->badgeClass(),
            'severity' => $this->severity->value,
            'severity_label' => $this->severity->label(),
            'severity_badge' => $this->severity->badgeClass(),
            'title' => $this->title,
            'body' => $this->body,
            'backups' => $backups,
            'no_category' => (bool) ($this->payload['no_category'] ?? false),
            'url' => $this->url,
            'first_detected_at' => format_datetime($this->first_detected_at),
            'last_detected_at' => format_datetime($this->last_detected_at),
            'state' => $this->resolved_at ? 'resolved' : ($this->acknowledged_at ? 'acknowledged' : 'open'),
            'state_note' => $this->resolved_at
                ? __('Tự đóng lúc :time', ['time' => format_datetime($this->resolved_at)])
                : ($this->acknowledged_at ? __(':name đã nhận lúc :time', ['name' => $this->acknowledgedBy?->name ?? '—', 'time' => format_datetime($this->acknowledged_at)]) : null),
            'ack_url' => $this->resolved_at || $this->acknowledged_at ? null : route('backend.trade-pool.alerts.acknowledge', $this->resource),
        ];
    }
}

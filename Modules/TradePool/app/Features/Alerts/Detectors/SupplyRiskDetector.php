<?php

namespace Modules\TradePool\Features\Alerts\Detectors;

use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Features\Alerts\Actions\FindBackupSuppliersAction;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Support\HeadroomStateResolver;

class SupplyRiskDetector implements AlertDetector
{
    public function __construct(private readonly FindBackupSuppliersAction $backups) {}

    public function type(): AlertType
    {
        return AlertType::SUPPLY_RISK;
    }

    public function detect(): iterable
    {
        $items = DealItem::query()
            ->whereIn('stage', (array) config('tradepool.alerts.supply_risk_stages'))
            ->with(['deal:id,uuid,code', 'ocopProduct:id,uuid,name,category_id', 'ocopSubject:id,uuid,name', 'productProfile.latestHeadroom'])
            ->get();

        $atRisk = $items
            ->map(fn (DealItem $item) => [$item, HeadroomStateResolver::resolve($item->productProfile?->latestHeadroom)])
            ->filter(fn (array $pair) => in_array($pair[1], [HeadroomState::LOW, HeadroomState::OUT_OF_SEASON, HeadroomState::STALE, HeadroomState::UNKNOWN], true));

        if ($atRisk->isEmpty()) {
            return [];
        }

        $backups = $this->backups->forCategories($atRisk->map(fn (array $pair) => $pair[0]->ocopProduct?->category_id)->filter()->unique()->values()->all());

        return $atRisk->map(function (array $pair) use ($backups) {
            [$item, $state] = $pair;
            $suggestions = $this->backups->pick($backups[$item->ocopProduct?->category_id] ?? [], $item->ocop_subject_id);
            $latest = $item->productProfile?->latestHeadroom;

            return new AlertCandidate(
                fingerprint: 'supply_risk:item:'.$item->id,
                type: AlertType::SUPPLY_RISK,
                severity: $state === HeadroomState::OUT_OF_SEASON ? AlertSeverity::ERROR : AlertSeverity::WARNING,
                title: __('Sắp hụt nguồn: :product — :deal', ['product' => $item->productName(), 'deal' => $item->deal->code]),
                body: __(':supplier · giai đoạn :stage · dư địa :state:date', [
                    'supplier' => $item->subjectName(),
                    'stage' => $item->stage->label(),
                    'state' => $state->label(),
                    'date' => $latest ? ' ('.__('cập nhật :date', ['date' => format_date($latest->created_at)]).')' : '',
                ]),
                url: route('backend.trade-pool.deal-items.show', $item),
                payload: ['state' => $state->value, 'stage' => $item->stage->value, 'backups' => $suggestions, 'no_category' => $item->ocopProduct?->category_id === null],
                ocopSubjectId: $item->ocop_subject_id,
                dealItemId: $item->id,
            );
        })->values()->all();
    }
}

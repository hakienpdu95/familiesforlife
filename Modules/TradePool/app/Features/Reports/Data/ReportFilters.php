<?php

namespace Modules\TradePool\Features\Reports\Data;

use Illuminate\Support\Carbon;

final class ReportFilters
{
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly ?string $provinceCode = null,
        public readonly ?int $campaignActivityId = null,
        public readonly ?string $buyerType = null,
    ) {}

    public static function fromArray(array $input): self
    {
        $to = isset($input['to']) ? Carbon::parse($input['to'])->endOfDay() : now()->endOfDay();
        $from = isset($input['from']) ? Carbon::parse($input['from'])->startOfDay() : $to->copy()->subMonthsNoOverflow(11)->startOfMonth();

        return new self(
            from: $from,
            to: $to,
            provinceCode: $input['province_code'] ?? null,
            campaignActivityId: isset($input['campaign_activity_id']) ? (int) $input['campaign_activity_id'] : null,
            buyerType: $input['buyer_type'] ?? null,
        );
    }

    /** @return array<string, string|int|null> */
    public function toQuery(): array
    {
        return array_filter([
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'province_code' => $this->provinceCode,
            'campaign_activity_id' => $this->campaignActivityId,
            'buyer_type' => $this->buyerType,
        ], fn ($v) => $v !== null && $v !== '');
    }
}

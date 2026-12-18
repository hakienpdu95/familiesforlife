<?php

namespace Modules\TradePool\Features\Milestones\Data;

use Spatie\LaravelData\Data;

class MilestoneData extends Data
{
    public function __construct(
        public readonly string $type,
        public readonly string $occurred_on,
        public readonly ?float $ordered_qty = null,
        public readonly ?float $delivered_qty = null,
        public readonly ?float $rejected_qty = null,
        public readonly ?float $amount = null,
        public readonly ?string $delivery_status = null,
        public readonly ?string $payment_status = null,
        public readonly ?float $paid_amount = null,
        public readonly ?string $note = null,
    ) {}
}

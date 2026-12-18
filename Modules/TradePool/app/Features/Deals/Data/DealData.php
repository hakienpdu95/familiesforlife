<?php

namespace Modules\TradePool\Features\Deals\Data;

use Spatie\LaravelData\Data;

class DealData extends Data
{
    public function __construct(
        public readonly ?int $owner_id = null,
        public readonly ?int $campaign_activity_id = null,
        public readonly ?float $success_fee_rate = null,
        public readonly ?string $mou_signed_on = null,
        public readonly ?string $note = null,
    ) {}
}

<?php

namespace Modules\TradePool\Features\Deals\Data;

use Spatie\LaravelData\Data;

class DealItemData extends Data
{
    public function __construct(
        public readonly ?float $agreed_unit_price = null,
        public readonly ?float $success_fee_rate = null,
        public readonly ?string $shipping_batch_code = null,
        public readonly ?string $delivery_note = null,
    ) {}
}

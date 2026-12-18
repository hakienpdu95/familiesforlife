<?php

namespace Modules\TradePool\Features\WholesalePricing\Data;

use Spatie\LaravelData\Data;

class PriceTierData extends Data
{
    public function __construct(
        public readonly float $min_qty,
        public readonly float $unit_price,
        public readonly ?float $max_qty = null,
    ) {}
}

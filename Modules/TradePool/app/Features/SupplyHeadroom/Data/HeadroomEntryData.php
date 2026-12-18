<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Data;

use Spatie\LaravelData\Data;

class HeadroomEntryData extends Data
{
    public function __construct(
        public readonly string $availability,
        public readonly ?float $available_qty = null,
        public readonly ?float $committed_qty = null,
        public readonly ?string $valid_until = null,
        public readonly ?string $note = null,
    ) {}
}

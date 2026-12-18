<?php

namespace Modules\TradePool\Features\Milestones\Data;

use Spatie\LaravelData\Data;

class ConfirmationData extends Data
{
    public function __construct(
        public readonly string $decision,
        public readonly ?float $confirmed_qty = null,
        public readonly ?float $confirmed_amount = null,
        public readonly ?int $quality_rating = null,
        public readonly ?string $comment = null,
    ) {}
}

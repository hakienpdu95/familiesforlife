<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Data;

use Spatie\LaravelData\Data;

class RecognitionData extends Data
{
    public function __construct(
        public readonly string $kind,
        public readonly string $level,
        public readonly string $decision_no,
        public readonly string $decision_date,
        public readonly string $issuer,
        public readonly int $recognition_year,
        public readonly ?int $ocop_product_id = null,
        public readonly ?string $valid_until = null,
        public readonly ?string $note = null,
    ) {}
}

<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Data;

use Spatie\LaravelData\Data;

class ProductProfileData extends Data
{
    public function __construct(
        public readonly string $unit,
        public readonly string $storage_class = 'ambient',
        public readonly bool $is_listed = false,
        public readonly ?string $pack_spec = null,
        public readonly ?float $moq = null,
        public readonly ?float $monthly_capacity = null,
        public readonly ?int $shelf_life_days = null,
        public readonly array $season_months = [],
        public readonly ?int $lead_time_days = null,
    ) {}
}

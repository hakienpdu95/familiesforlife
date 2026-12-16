<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Data;

use Spatie\LaravelData\Data;

class ProvinceCampaignData extends Data
{
    public function __construct(
        public readonly int $year,
        public readonly string $name_vi,
        public readonly ?string $badge = null,
        public readonly ?string $name_en = null,
        public readonly ?string $theme_vi = null,
        public readonly ?string $theme_en = null,
        public readonly ?string $intro = null,
        public readonly array $palette = [],
        public readonly array $stats = [],
        public readonly array $milestones = [],
        public readonly ?string $legal_reference = null,
        public readonly ?string $legal_url = null,
        public readonly ?string $directing_agencies = null,
        public readonly ?string $source_note = null,
        public readonly ?string $starts_on = null,
        public readonly ?string $ends_on = null,
        public readonly bool $is_spotlight = false,
        public readonly bool $remove_logo = false,
    ) {}
}

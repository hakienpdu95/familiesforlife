<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryInterface;

final readonly class BuildActivityRadarQuery implements QueryInterface
{
    public function __construct(
        public ?int $campaignId,
        public string $window = 'rolling',
        public int $horizonDays = 90,
        public ?string $from = null,
        public ?string $to = null,
        public array $regionIds = [],
        public array $provinceIds = [],
        public array $statuses = [],
        public array $tags = [],
    ) {}
}

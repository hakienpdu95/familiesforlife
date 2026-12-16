<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryInterface;

final readonly class ListCampaignActivitiesQuery implements QueryInterface
{
    public function __construct(
        public int $campaignId,
        public ?int $organizerProvinceId = null,
    ) {}
}

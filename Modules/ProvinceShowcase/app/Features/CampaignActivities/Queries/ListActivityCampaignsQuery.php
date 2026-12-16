<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryInterface;

final readonly class ListActivityCampaignsQuery implements QueryInterface
{
    public function __construct(public int $provinceId) {}
}

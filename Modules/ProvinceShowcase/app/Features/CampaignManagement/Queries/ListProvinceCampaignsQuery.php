<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Queries;

use App\Shared\Contracts\QueryInterface;

class ListProvinceCampaignsQuery implements QueryInterface
{
    public function __construct(
        public readonly int $provinceId,
    ) {}
}

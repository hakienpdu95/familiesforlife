<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class DeleteProvinceCampaignAction
{
    use AsAction;

    public function handle(ProvinceCampaign $campaign): void
    {
        $logo = $campaign->logo;

        $campaign->forceDelete();

        if ($logo) {
            Storage::disk('public')->delete($logo);
        }

        Cache::forget(ProvinceCampaign::CACHE_KEY);
    }
}

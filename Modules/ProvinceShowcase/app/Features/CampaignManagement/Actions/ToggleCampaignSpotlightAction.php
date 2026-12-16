<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class ToggleCampaignSpotlightAction
{
    use AsAction;

    public function handle(ProvinceCampaign $campaign, bool $spotlight): ProvinceCampaign
    {
        DB::transaction(function () use ($campaign, $spotlight) {
            if ($spotlight) {
                $this->unsetOthers($campaign->getKey());
            }

            $campaign->update(['is_spotlight' => $spotlight]);
        });

        Cache::forget(ProvinceCampaign::CACHE_KEY);

        return $campaign;
    }

    public function unsetOthers(?int $exceptId): void
    {
        ProvinceCampaign::query()
            ->where('is_spotlight', true)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->lockForUpdate()
            ->get()
            ->each(fn (ProvinceCampaign $other) => $other->update(['is_spotlight' => false]));
    }
}

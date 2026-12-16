<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Models\CampaignActivity;

class DeleteCampaignActivityAction
{
    use AsAction;

    public function handle(CampaignActivity $activity): void
    {
        DB::transaction(function () use ($activity) {
            Event::withTrashed()->where('campaign_activity_id', $activity->getKey())->update(['campaign_activity_id' => null]);
            $activity->forceDelete();
        });
    }
}

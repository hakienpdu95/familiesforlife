<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\CampaignActivityGroup;

class DeleteActivityGroupAction
{
    use AsAction;

    public function handle(CampaignActivityGroup $group): void
    {
        DB::transaction(function () use ($group) {
            CampaignActivity::where('group_id', $group->getKey())->update(['group_id' => $group->parent_id]);
            CampaignActivityGroup::where('parent_id', $group->getKey())->update(['parent_id' => $group->parent_id]);
            $group->forceDelete();
        });
    }
}

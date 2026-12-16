<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\CampaignActivityGroup;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class SaveActivityGroupAction
{
    use AsAction;

    public function handle(ProvinceCampaign $campaign, ?CampaignActivityGroup $group, array $data): CampaignActivityGroup
    {
        $group ??= new CampaignActivityGroup;

        if (! $group->exists && ! isset($data['sort_order'])) {
            $data['sort_order'] = (int) CampaignActivityGroup::where('campaign_id', $campaign->getKey())->max('sort_order') + 1;
        }

        $data['fields'] = ResolveGroupFieldsAction::normalizeDefinitions($data['fields'] ?? []);

        $group->fill($data);
        $group->campaign_id = $campaign->getKey();
        $group->save();

        return $group;
    }
}

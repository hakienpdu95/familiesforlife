<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class SaveCampaignActivityAction
{
    use AsAction;

    public function __construct(private readonly ParseActivityTimeAction $parseTime) {}

    public function handle(ProvinceCampaign $campaign, ?CampaignActivity $activity, array $data): CampaignActivity
    {
        $activity ??= new CampaignActivity(['campaign_id' => $campaign->getKey()]);

        if (empty($data['starts_on'])) {
            $parsed = $this->parseTime->handle($data['time_label'] ?? null, (int) $campaign->year);
            $data['starts_on'] = $parsed['starts_on'];
            $data['ends_on'] = $parsed['ends_on'];
            $data['date_precision'] = $parsed['date_precision'];
            $data['is_lunar'] = ($data['is_lunar'] ?? false) || $parsed['is_lunar'];
        } else {
            $data['ends_on'] = $data['ends_on'] ?? $data['starts_on'];
            $data['date_precision'] = $data['date_precision'] ?? ActivityDatePrecision::Day->value;
        }

        if (! $activity->exists && ! isset($data['sort_order'])) {
            $data['sort_order'] = (int) CampaignActivity::where('campaign_id', $campaign->getKey())->max('sort_order') + 1;
        }

        $activity->fill($data);
        $activity->campaign_id = $campaign->getKey();
        $activity->save();

        return $activity;
    }
}

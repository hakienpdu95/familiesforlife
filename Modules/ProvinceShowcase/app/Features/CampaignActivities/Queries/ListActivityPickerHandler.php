<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\ProvinceShowcase\Models\CampaignActivity;

class ListActivityPickerHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        return CampaignActivity::query()
            ->with(['campaign:id,year,name_vi', 'organizerProvince:id,name'])
            ->whereHas('campaign')
            ->orderBy('campaign_id')
            ->orderByRaw('starts_on is null, starts_on')
            ->get(['id', 'campaign_id', 'organizer_province_id', 'organizer_name', 'title', 'time_label', 'starts_on', 'ends_on'])
            ->groupBy(fn (CampaignActivity $a) => $a->campaign->year.' · '.$a->campaign->name_vi)
            ->map(fn (Collection $items) => $items->map(fn (CampaignActivity $a) => (object) [
                'id' => $a->id,
                'label' => $a->title.' — '.collect([$a->organizerLabel(), $a->timeText()])->filter()->implode(', '),
            ])->values());
    }
}

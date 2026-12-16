<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class ListActivityCampaignsHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        /** @var ListActivityCampaignsQuery $query */
        $participating = CampaignActivity::query()
            ->where('organizer_province_id', $query->provinceId)
            ->selectRaw('campaign_id, count(*) as total')
            ->groupBy('campaign_id')
            ->pluck('total', 'campaign_id');

        return ProvinceCampaign::query()
            ->with('province:id,name')
            ->withCount('activities')
            ->where(fn ($q) => $q->where('province_id', $query->provinceId)
                ->orWhereIn('id', $participating->keys())
                ->orWhere('is_spotlight', true))
            ->orderByDesc('is_spotlight')
            ->orderByDesc('year')
            ->get()
            ->map(fn (ProvinceCampaign $c) => (object) [
                'id' => $c->id,
                'year' => $c->year,
                'name' => $c->name_vi,
                'host_province_id' => $c->province_id,
                'host_name' => $c->province?->name,
                'is_host' => (int) $c->province_id === $query->provinceId,
                'is_spotlight' => $c->is_spotlight,
                'total' => $c->activities_count,
                'mine' => (int) ($participating[$c->id] ?? 0),
            ]);
    }
}

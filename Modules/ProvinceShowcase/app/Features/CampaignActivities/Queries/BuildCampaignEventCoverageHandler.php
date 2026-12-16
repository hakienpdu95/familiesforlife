<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Enums\CampaignActivityStatus;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class BuildCampaignEventCoverageHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): ?array
    {
        /** @var BuildCampaignEventCoverageQuery $query */
        $campaigns = ProvinceCampaign::query()->withCount('activities')->having('activities_count', '>', 0)
            ->orderByDesc('is_spotlight')->orderByDesc('year')->get(['id', 'year', 'name_vi', 'is_spotlight', 'province_id']);
        $campaign = $campaigns->firstWhere('id', $query->campaignId) ?? $campaigns->first();

        if (! $campaign) {
            return null;
        }

        $today = now()->startOfDay();
        $activities = CampaignActivity::query()
            ->where('campaign_id', $campaign->id)
            ->with(['organizerProvince:id,name', 'events:id,uuid,status,campaign_activity_id'])
            ->get();

        $active = $activities->reject(fn ($a) => $a->status === CampaignActivityStatus::Cancelled);
        $withEvent = $active->filter(fn ($a) => $a->events->isNotEmpty());
        $published = $active->filter(fn ($a) => $a->events->contains(fn (Event $e) => $e->status->value === 'published'));
        $pending = $active->filter(fn ($a) => $a->events->isNotEmpty() && ! $a->events->contains(fn (Event $e) => $e->status->value === 'published'));

        $upcoming = $active
            ->filter(fn ($a) => $a->events->isEmpty() && $a->starts_on && $a->starts_on->gte($today))
            ->sortBy('starts_on')
            ->take(6)
            ->map(fn (CampaignActivity $a) => (object) [
                'id' => $a->id,
                'title' => $a->title,
                'time' => $a->timeText(),
                'days' => (int) $today->diffInDays($a->starts_on),
                'exact' => $a->date_precision === ActivityDatePrecision::Day,
                'province' => $a->organizerLabel(),
                'activity_url' => $a->organizer_province_id
                    ? route('backend.provinces.activities.index', ['province' => $a->organizer_province_id, 'campaign' => $campaign->id]).'#activity-'.$a->id
                    : null,
            ])
            ->values();

        $provinces = $active->groupBy(fn ($a) => $a->organizerLabel() ?? '—')
            ->map(fn ($g, $name) => (object) [
                'name' => preg_replace('/^(Thành phố|Tỉnh)\s+/u', '', (string) $name),
                'province_id' => $g->first()->organizer_province_id,
                'total' => $g->count(),
                'with_event' => $g->filter(fn ($a) => $a->events->isNotEmpty())->count(),
                'published' => $g->filter(fn ($a) => $a->events->contains(fn (Event $e) => $e->status->value === 'published'))->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $total = max(1, $active->count());

        return [
            'campaign' => $campaign,
            'campaigns' => $campaigns,
            'total' => $active->count(),
            'with_event' => $withEvent->count(),
            'published' => $published->count(),
            'pending' => $pending->count(),
            'without_event' => $active->count() - $withEvent->count(),
            'coverage' => (int) round($withEvent->count() / $total * 100),
            'published_rate' => (int) round($published->count() / $total * 100),
            'upcoming' => $upcoming,
            'upcoming_total' => $active->filter(fn ($a) => $a->events->isEmpty() && $a->starts_on && $a->starts_on->gte($today))->count(),
            'provinces' => $provinces,
        ];
    }
}

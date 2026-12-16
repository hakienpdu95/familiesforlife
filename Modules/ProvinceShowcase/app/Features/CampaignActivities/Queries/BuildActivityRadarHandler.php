<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Enums\CampaignActivityStatus;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Modules\ProvinceShowcase\Support\ActivityPeriods;

class BuildActivityRadarHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): array
    {
        /** @var BuildActivityRadarQuery $query */
        $today = now()->startOfDay()->toImmutable();
        $campaigns = ProvinceCampaign::query()->withCount('activities')->orderByDesc('is_spotlight')->orderByDesc('year')->get(['id', 'year', 'name_vi', 'is_spotlight', 'province_id']);
        $campaign = $query->campaignId ? $campaigns->firstWhere('id', $query->campaignId) : null;
        $year = $campaign?->year ?? $today->year;
        $presets = ['next3' => 3, 'next6' => 6, 'rolling' => 12];
        $window = in_array($query->window, ['next3', 'next6', 'rolling', 'year', 'custom'], true) ? $query->window : 'rolling';
        $customFrom = $this->month($query->from);
        $customTo = $this->month($query->to);
        if ($window === 'custom' && ! $customFrom) {
            $window = 'rolling';
        }
        [$start, $count] = match ($window) {
            'year' => [CarbonImmutable::create($year, 1, 1), 12],
            'custom' => [$customFrom, min(24, max(1, $customFrom->diffInMonths(($customTo && $customTo->gte($customFrom)) ? $customTo : $customFrom) + 1))],
            default => [$today->startOfMonth(), $presets[$window]],
        };
        $count = (int) round($count);

        $months = collect(range(0, $count - 1))->map(function ($i) use ($start, $today) {
            $m = $start->addMonths($i);

            return (object) [
                'key' => $m->format('Y-m'),
                'label' => ActivityPeriods::monthLabel($m, false),
                'year' => $m->year,
                'quarter' => ActivityPeriods::quarterOf($m->format('Y-m')),
                'is_current' => $m->format('Y-m') === $today->format('Y-m'),
                'is_past' => $m->endOfMonth()->lt($today),
            ];
        });
        $quarters = $months->groupBy('quarter')->map(fn ($g, $k) => (object) [
            'key' => $k,
            'label' => ActivityPeriods::quarterLabel($k),
            'span' => $g->count(),
            'partial' => $g->count() < 3,
            'is_current' => $g->contains('is_current', true),
        ])->values();
        $monthKeys = $months->pluck('key')->all();
        $quarterKeys = $quarters->pluck('key')->all();

        $activities = CampaignActivity::query()
            ->when($campaign, fn ($q) => $q->where('campaign_id', $campaign->id))
            ->when($query->provinceIds, fn ($q, $ids) => $q->whereIn('organizer_province_id', $ids))
            ->when($query->regionIds, fn ($q, $ids) => $q->whereHas('organizerProvince', fn ($p) => $p->whereIn('region_id', $ids)))
            ->when($query->statuses, fn ($q, $st) => $q->whereIn('status', $st))
            ->whereHas('campaign')
            ->with(['organizerProvince:id,name,short_name,slug', 'events:id,status,campaign_activity_id', 'campaign:id,year,name_vi'])
            ->get()
            ->when($query->tags, fn ($c) => $c->filter(fn (CampaignActivity $a) => array_intersect($query->tags, (array) $a->tags))->values());

        $horizon = $today->addDays($query->horizonDays);
        $items = $activities->map(function (CampaignActivity $a) use ($today) {
            $months = ActivityPeriods::months($a);

            return (object) [
                'model' => $a,
                'id' => $a->id,
                'organizer_key' => $a->organizer_province_id ? 'p'.$a->organizer_province_id : 'n:'.($a->organizer_name ?? '?'),
                'months' => $months,
                'quarters' => ActivityPeriods::quarters($months),
                'fuzzy' => ActivityPeriods::isFuzzy($a),
                'exact' => $a->date_precision === ActivityDatePrecision::Day,
                'has_venue' => filled($a->venue_text) || $a->venue_province_id || $a->venue_country,
                'published' => $a->events->contains(fn (Event $e) => $e->status->value === 'published'),
                'active' => ! in_array($a->status, [CampaignActivityStatus::Cancelled, CampaignActivityStatus::Done], true),
                'days' => $a->starts_on && $a->starts_on->gte($today) ? (int) $today->diffInDays($a->starts_on) : null,
                'ongoing' => $a->starts_on && $a->starts_on->lt($today) && ($a->ends_on ?? $a->starts_on)->gte($today),
            ];
        });

        $cell = function (Collection $list) {
            return [
                'n' => $list->count(),
                'fuzzy' => $list->where('fuzzy', true)->count(),
                'titles' => $list->take(5)->map(fn ($i) => $i->model->title)->values()->all(),
                'more' => max(0, $list->count() - 5),
            ];
        };

        $rows = $items->groupBy('organizer_key')->map(function (Collection $list, $key) use ($monthKeys, $quarterKeys, $cell, $campaign) {
            $first = $list->first()->model;
            $province = $first->organizerProvince;
            $next = $list->filter(fn ($i) => $i->days !== null && $i->active)->sortBy('days')->first();
            $inWindow = $list->filter(fn ($i) => array_intersect($i->months, $monthKeys))->count();
            $score = $list->sum(fn ($i) => (int) $i->exact + (int) $i->has_venue + (int) $i->published);

            return (object) [
                'key' => $key,
                'province_id' => $province?->id,
                'name' => $province?->name ?? $first->organizer_name ?? __('Chưa gán'),
                'short' => $province ? (string) preg_replace('/^(Thành phố|Tỉnh)\s+/u', '', $province->name) : ($first->organizer_name ?? '—'),
                'total' => $list->count(),
                'in_window' => $inWindow,
                'cells' => collect($monthKeys)->mapWithKeys(fn ($k) => [$k => $cell($list->filter(fn ($i) => in_array($k, $i->months, true)))])->all(),
                'qcells' => collect($quarterKeys)->mapWithKeys(fn ($k) => [$k => $cell($list->filter(fn ($i) => in_array($k, $i->quarters, true)))])->all(),
                'outside' => $list->filter(fn ($i) => ! array_intersect($i->months, $monthKeys))->count(),
                'next_days' => $next?->days,
                'next_title' => $next?->model->title,
                'next_time' => $next?->model->timeText(),
                'readiness' => (int) round($score / max(1, $list->count() * 3) * 100),
                'url' => $province ? route('backend.provinces.activities.index', ['province' => $province->id, 'campaign' => $campaign?->id ?? $first->campaign_id]) : null,
            ];
        })->values();

        $maxCell = max(1, (int) $rows->flatMap(fn ($r) => collect($r->cells)->pluck('n'))->max());
        $maxQ = max(1, (int) $rows->flatMap(fn ($r) => collect($r->qcells)->pluck('n'))->max());

        $monthTotals = collect($monthKeys)->mapWithKeys(fn ($k) => [$k => $cell($items->filter(fn ($i) => in_array($k, $i->months, true)))]);
        $quarterTotals = collect($quarterKeys)->mapWithKeys(fn ($k) => [$k => $cell($items->filter(fn ($i) => in_array($k, $i->quarters, true)))]);

        $upcoming = $items->filter(fn ($i) => $i->active && (($i->days !== null && $i->model->starts_on->lte($horizon)) || $i->ongoing))
            ->sortBy(fn ($i) => $i->days ?? -1)
            ->take(8)
            ->map(fn ($i) => $this->brief($i, $campaign))
            ->values();

        $attention = $items->filter(fn ($i) => $i->active && $i->days !== null && $i->model->starts_on->lte($horizon) && (! $i->exact || ! $i->has_venue))
            ->sortBy('days')
            ->map(function ($i) use ($campaign) {
                $b = $this->brief($i, $campaign);
                $b->reasons = array_values(array_filter([! $i->exact ? __('Chưa chốt ngày') : null, ! $i->has_venue ? __('Chưa rõ địa điểm') : null]));

                return $b;
            })
            ->values();

        $nextQuarter = ActivityPeriods::quarterOf($today->addMonths(3)->format('Y-m'));
        $thisQuarter = ActivityPeriods::quarterOf($today->format('Y-m'));
        $next30 = $today->addDays(30);

        return [
            'campaign' => $campaign,
            'campaigns' => $campaigns,
            'window' => $window,
            'from' => $months->first()->key,
            'to' => $months->last()->key,
            'filtered' => (bool) ($query->provinceIds || $query->regionIds || $query->statuses || $query->tags),
            'months' => $months,
            'quarters' => $quarters,
            'rows' => $rows,
            'max_cell' => $maxCell,
            'max_q' => $maxQ,
            'month_totals' => $monthTotals,
            'quarter_totals' => $quarterTotals,
            'max_month_total' => max(1, (int) $monthTotals->max('n')),
            'upcoming' => $upcoming,
            'attention' => $attention,
            'horizon_days' => $query->horizonDays,
            'kpi' => [
                'total' => $items->count(),
                'provinces' => $rows->whereNotNull('province_id')->count(),
                'next30' => $items->filter(fn ($i) => $i->active && (($i->days !== null && $i->model->starts_on->lte($next30)) || $i->ongoing))->count(),
                'this_quarter' => $items->filter(fn ($i) => in_array($thisQuarter, $i->quarters, true))->count(),
                'this_quarter_label' => ActivityPeriods::quarterLabel($thisQuarter),
                'next_quarter' => $items->filter(fn ($i) => in_array($nextQuarter, $i->quarters, true))->count(),
                'next_quarter_label' => ActivityPeriods::quarterLabel($nextQuarter),
                'readiness' => (int) round($items->sum(fn ($i) => (int) $i->exact + (int) $i->has_venue + (int) $i->published) / max(1, $items->count() * 3) * 100),
                'published' => $items->where('published', true)->count(),
                'abroad' => $items->filter(fn ($i) => $i->model->isAbroad())->count(),
                'unscheduled' => $items->filter(fn ($i) => ! $i->months)->count(),
                'attention' => $attention->count(),
            ],
        ];
    }

    private function month(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/^(\d{4})-(\d{2})$/', $value, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], 1);
    }

    private function brief(object $i, ?ProvinceCampaign $campaign): object
    {
        $a = $i->model;

        return (object) [
            'id' => $a->id,
            'title' => $a->title,
            'time' => $a->timeText(),
            'days' => $i->days,
            'ongoing' => $i->ongoing,
            'exact' => $i->exact,
            'fuzzy' => $i->fuzzy,
            'start' => $a->starts_on,
            'province' => $a->organizerLabel(),
            'venue' => $a->isAbroad() ? $a->venue_country : $a->venue_text,
            'abroad' => $a->isAbroad(),
            'status' => $a->status,
            'url' => $a->organizer_province_id
                ? route('backend.provinces.activities.index', ['province' => $a->organizer_province_id, 'campaign' => $campaign?->id ?? $a->campaign_id]).'#activity-'.$a->id
                : null,
        ];
    }
}

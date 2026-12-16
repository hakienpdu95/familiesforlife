<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Modules\ProvinceShowcase\Support\ActivityPeriods;

class ListCampaignActivitiesHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        /** @var ListCampaignActivitiesQuery $query */
        $today = now()->startOfDay();
        $year = (int) (ProvinceCampaign::whereKey($query->campaignId)->value('year') ?: $today->year);
        $yearStart = CarbonImmutable::create($year, 1, 1);
        $yearDays = $yearStart->daysInYear;

        return CampaignActivity::query()
            ->where('campaign_id', $query->campaignId)
            ->when($query->organizerProvinceId, fn ($q, $id) => $q->where('organizer_province_id', $id))
            ->with(['group:id,code,name', 'organizerProvince:id,name,short_name', 'venueProvince:id,name', 'events:id,uuid,title,status,start_date,campaign_activity_id'])
            ->get()
            ->sortBy([
                fn ($a, $b) => strcoll(self::sortName($a), self::sortName($b)),
                fn ($a, $b) => [$a->starts_on?->timestamp ?? PHP_INT_MAX, $a->sort_order] <=> [$b->starts_on?->timestamp ?? PHP_INT_MAX, $b->sort_order],
            ])
            ->values()
            ->map(function (CampaignActivity $a) use ($today, $yearStart, $yearDays) {
                $precision = $a->date_precision ?? ActivityDatePrecision::Unknown;
                $bucket = match (true) {
                    $a->starts_on === null => 'unknown',
                    in_array($precision, [ActivityDatePrecision::Day, ActivityDatePrecision::Month], true) => 'm'.$a->starts_on->month,
                    $precision === ActivityDatePrecision::Quarter => 'q'.$a->starts_on->quarter,
                    $precision === ActivityDatePrecision::Year => 'year',
                    default => 'unknown',
                };
                $organizer = $a->organizerLabel();
                $bar = null;
                if ($a->starts_on) {
                    $from = max(0, $yearStart->diffInDays($a->starts_on, false));
                    $to = min($yearDays, $yearStart->diffInDays($a->ends_on ?? $a->starts_on, false) + 1);
                    if ($to > 0 && $from < $yearDays) {
                        $bar = ['left' => round($from / $yearDays * 100, 3), 'width' => round(max(0.9, ($to - $from) / $yearDays * 100), 3)];
                    }
                }
                $venueKey = match (true) {
                    (bool) $a->venue_country && $a->isAbroad() => 'c:'.$a->venue_country,
                    (bool) $a->venue_province_id => 'p'.$a->venue_province_id,
                    filled($a->venue_text) => 't:'.$a->venue_text,
                    default => 'none',
                };
                $publicEvent = $a->events->contains(fn (Event $e) => $e->status->value === 'published');
                $hasVenue = $venueKey !== 'none';
                $exact = $precision === ActivityDatePrecision::Day;
                $tags = array_values((array) $a->tags);

                return (object) [
                    'id' => $a->id,
                    'group_id' => $a->group_id,
                    'group_label' => $a->group?->label(),
                    'organizer_province_id' => $a->organizer_province_id,
                    'organizer_name' => $a->organizer_name,
                    'organizer_label' => $organizer,
                    'organizer_key' => $a->organizer_province_id ? 'p'.$a->organizer_province_id : ($a->organizer_name ? 'n:'.$a->organizer_name : 'none'),
                    'title' => $a->title,
                    'time_label' => $a->time_label,
                    'time_text' => $a->timeText(),
                    'starts_on' => $a->starts_on?->toDateString(),
                    'ends_on' => $a->ends_on?->toDateString(),
                    'date_precision' => $precision->value,
                    'is_lunar' => $a->is_lunar,
                    'bucket' => $bucket,
                    'is_past' => $a->ends_on !== null && $a->ends_on->lt($today),
                    'days_until' => $a->starts_on && $a->starts_on->gte($today) ? (int) $today->diffInDays($a->starts_on) : null,
                    'is_tentative' => str_contains(mb_strtolower((string) $a->time_label), 'dự kiến'),
                    'bar' => $bar,
                    'months' => $months = ActivityPeriods::months($a),
                    'quarters' => ActivityPeriods::quarters($months),
                    'venue_key' => $venueKey,
                    'venue_label' => $a->isAbroad() ? $a->venue_country : ($a->venueProvince?->name ?? $a->venue_text),
                    'ready' => ['date' => $exact, 'venue' => $hasVenue, 'event' => $publicEvent],
                    'ready_score' => (int) $exact + (int) $hasVenue + (int) $publicEvent,
                    'venue_text' => $a->venue_text,
                    'venue_province_id' => $a->venue_province_id,
                    'venue_country' => $a->venue_country,
                    'is_abroad' => $a->isAbroad(),
                    'is_home' => $a->venue_province_id && $a->venue_province_id === $a->organizer_province_id,
                    'is_away' => $a->venue_province_id && $a->organizer_province_id && $a->venue_province_id !== $a->organizer_province_id,
                    'format' => $a->format?->value,
                    'format_label' => $a->format?->label(),
                    'host_agency' => $a->host_agency,
                    'partner_agencies' => $a->partner_agencies,
                    'status' => $a->status->value,
                    'status_label' => $a->status->label(),
                    'status_badge' => $a->status->badgeClass(),
                    'tags' => $tags,
                    'extra_fields' => (object) ((array) $a->extra_fields),
                    'source_ref' => $a->source_ref,
                    'notes' => $a->notes,
                    'events' => $a->events->map(fn (Event $e) => [
                        'id' => $e->id,
                        'title' => $e->title,
                        'status' => $e->status->value,
                        'status_label' => $e->status->label(),
                        'status_badge' => $e->status->badgeClass(),
                        'edit_url' => route('backend.event.edit', $e),
                    ])->values()->all(),
                    'search' => mb_strtolower(implode(' ', array_filter([$a->title, $organizer, $a->venue_text, $a->venue_country, $a->host_agency, $a->partner_agencies, $a->time_label, implode(' ', $tags), $a->source_ref]))),
                ];
            });
    }

    private static function sortName(CampaignActivity $a): string
    {
        $name = $a->organizerProvince?->name ?? $a->organizer_name ?? "\u{10FFFF}";

        return Str::ascii(preg_replace('/^(Thành phố|Tỉnh)\s+/u', '', $name));
    }
}

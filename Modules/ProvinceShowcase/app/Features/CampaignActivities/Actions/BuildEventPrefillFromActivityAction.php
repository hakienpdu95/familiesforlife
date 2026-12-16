<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Enums\ActivityFormat;
use Modules\ProvinceShowcase\Models\CampaignActivity;

class BuildEventPrefillFromActivityAction
{
    use AsAction;

    public function handle(CampaignActivity $activity): array
    {
        $activity->loadMissing(['campaign:id,year,name_vi', 'venueProvince:id,name,province_code', 'organizerProvince:id,name']);
        $exact = $activity->date_precision === ActivityDatePrecision::Day && $activity->starts_on;

        return [
            'campaign_activity_id' => $activity->id,
            'title' => $this->cut($activity->title, 150),
            'short_title' => $this->cut($activity->title, 55),
            'start_date' => $exact ? $activity->starts_on->toDateString() : null,
            'end_date' => $exact ? ($activity->ends_on ?? $activity->starts_on)->toDateString() : null,
            'location_type' => $activity->format === ActivityFormat::Online ? 'online' : 'physical',
            'venue_name' => $activity->venue_text ? Str::limit($activity->venue_text, 150, '') : null,
            'province_code' => $activity->venueProvince?->province_code,
            '_summary' => [
                'title' => $activity->title,
                'campaign' => $activity->campaign ? $activity->campaign->year.' · '.$activity->campaign->name_vi : null,
                'organizer' => $activity->organizerLabel(),
                'time' => $activity->timeText(),
                'venue' => $activity->venue_text,
                'host' => $activity->host_agency,
                'exact' => (bool) $exact,
            ],
        ];
    }

    private function cut(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $slice = mb_substr($text, 0, $max);
        $space = mb_strrpos($slice, ' ');

        return rtrim($space ? mb_substr($slice, 0, $space) : $slice, ' ,-–');
    }
}

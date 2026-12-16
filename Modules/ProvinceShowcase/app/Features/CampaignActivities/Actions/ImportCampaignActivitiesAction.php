<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Enums\CampaignActivityStatus;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class ImportCampaignActivitiesAction
{
    use AsAction;

    public function __construct(
        private readonly SaveCampaignActivityAction $save,
        private readonly ResolveProvinceFromTextAction $resolveProvince,
    ) {}

    public function handle(ProvinceCampaign $campaign, array $rows, ?int $groupId, ?int $defaultOrganizerId, ?string $sourcePrefix = null): int
    {
        return DB::transaction(function () use ($campaign, $rows, $groupId, $defaultOrganizerId, $sourcePrefix) {
            $count = 0;
            $lastOrganizer = null;

            foreach ($rows as $i => $row) {
                $row = array_map(fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) $v)), array_pad(array_values($row), 6, ''));
                [$organizer, $title, $time, $venue, $host, $partners] = $row;

                if ($title === '') {
                    continue;
                }

                $organizer = $organizer !== '' ? $organizer : $lastOrganizer;
                $lastOrganizer = $organizer;
                $organizerId = $organizer !== null ? $this->resolveProvince->handle($organizer) : null;
                $venueProvinceId = $this->resolveProvince->handle($venue);

                $this->save->handle($campaign, null, [
                    'group_id' => $groupId,
                    'organizer_province_id' => $organizerId ?? $defaultOrganizerId,
                    'organizer_name' => $organizerId || $organizer === null ? null : $organizer,
                    'title' => mb_substr($title, 0, 500),
                    'time_label' => $time !== '' ? mb_substr($time, 0, 160) : null,
                    'venue_text' => $venue !== '' ? $venue : null,
                    'venue_province_id' => $venueProvinceId,
                    'host_agency' => $host !== '' ? $host : null,
                    'partner_agencies' => $partners !== '' ? $partners : null,
                    'status' => CampaignActivityStatus::Planned->value,
                    'source_ref' => $sourcePrefix ? $sourcePrefix.' #'.($i + 1) : null,
                ]);
                $count++;
            }

            return $count;
        });
    }
}

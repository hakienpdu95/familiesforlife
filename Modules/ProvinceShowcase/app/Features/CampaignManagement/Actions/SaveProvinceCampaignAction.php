<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Actions;

use App\Models\Province;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Features\CampaignManagement\Data\ProvinceCampaignData;
use Modules\ProvinceShowcase\Features\ProvinceManagement\Actions\StoreProvinceImageAction;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class SaveProvinceCampaignAction
{
    use AsAction;

    public function __construct(
        private readonly StoreProvinceImageAction $storeImage,
        private readonly ToggleCampaignSpotlightAction $spotlight,
    ) {}

    public function handle(Province $province, ProvinceCampaignData $data, ?ProvinceCampaign $campaign = null, ?UploadedFile $logo = null): ProvinceCampaign
    {
        $campaign ??= new ProvinceCampaign(['province_id' => $province->getKey()]);
        $oldLogo = $campaign->logo;
        $newLogo = $logo ? $this->storeImage->handle($logo, 'campaigns') : null;
        $size = $logo ? @getimagesize($logo->getRealPath()) : null;

        try {
            $campaign = DB::transaction(function () use ($campaign, $data, $newLogo, $oldLogo, $size) {
                if ($data->is_spotlight) {
                    $this->spotlight->unsetOthers($campaign->getKey());
                }

                $logoPath = $newLogo ?? ($data->remove_logo ? null : $oldLogo);
                $keepSize = $logoPath === $oldLogo;

                $campaign->fill([
                    'year' => $data->year,
                    'badge' => $data->badge,
                    'name_vi' => $data->name_vi,
                    'name_en' => $data->name_en,
                    'theme_vi' => $data->theme_vi,
                    'theme_en' => $data->theme_en,
                    'intro' => $data->intro,
                    'palette' => $data->palette ?: null,
                    'stats' => $data->stats ?: null,
                    'milestones' => $data->milestones ?: null,
                    'legal_reference' => $data->legal_reference,
                    'legal_url' => $data->legal_url,
                    'directing_agencies' => $data->directing_agencies,
                    'source_note' => $data->source_note,
                    'starts_on' => $data->starts_on,
                    'ends_on' => $data->ends_on,
                    'is_spotlight' => $data->is_spotlight,
                    'logo' => $logoPath,
                    'logo_width' => $logoPath ? ($keepSize ? $campaign->logo_width : ($size[0] ?? null)) : null,
                    'logo_height' => $logoPath ? ($keepSize ? $campaign->logo_height : ($size[1] ?? null)) : null,
                ])->save();

                return $campaign;
            });
        } catch (\Throwable $e) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $e;
        }

        if ($oldLogo && $oldLogo !== $campaign->logo) {
            Storage::disk('public')->delete($oldLogo);
        }

        Cache::forget(ProvinceCampaign::CACHE_KEY);

        return $campaign;
    }
}

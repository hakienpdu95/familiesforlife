<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Enums\HeadroomDataQuality;
use Modules\TradePool\Enums\HeadroomSource;
use Modules\TradePool\Features\SupplyHeadroom\Data\HeadroomEntryData;
use Modules\TradePool\Models\SupplyHeadroom;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeProductProfile;

class RecordHeadroomAction
{
    use AsAction;

    /** @param array<string, mixed> $context */
    public function handle(
        TradeProductProfile $profile,
        HeadroomEntryData $data,
        HeadroomSource $source,
        HeadroomDataQuality $quality,
        ?TradeAccessLink $link = null,
        array $context = [],
    ): SupplyHeadroom {
        $availability = HeadroomAvailability::from($data->availability);

        $headroom = new SupplyHeadroom([
            'ocop_product_id' => $profile->ocop_product_id,
            'ocop_subject_id' => $profile->ocop_subject_id,
            'availability' => $availability,
            'available_qty' => $availability === HeadroomAvailability::OUT_OF_SEASON ? null : $data->available_qty,
            'committed_qty' => $data->committed_qty,
            'unit' => $profile->unit,
            'valid_until' => $data->valid_until,
            'data_quality' => $quality,
            'source' => $source,
            'access_link_id' => $link?->id,
            'recorded_by' => $link ? null : auth()->id(),
            'note' => $data->note,
        ]);

        if ($context === []) {
            $headroom->save();

            return $headroom;
        }

        $headroom->disableLogging();
        $headroom->save();

        activity()
            ->performedOn($headroom)
            ->event('created')
            ->withProperties([
                'attributes' => $headroom->only($headroom->getFillable()),
                ...$context,
            ])
            ->log('created');

        return $headroom;
    }
}

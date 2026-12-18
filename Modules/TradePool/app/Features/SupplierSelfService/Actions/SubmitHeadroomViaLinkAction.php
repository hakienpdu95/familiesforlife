<?php

namespace Modules\TradePool\Features\SupplierSelfService\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\HeadroomDataQuality;
use Modules\TradePool\Enums\HeadroomSource;
use Modules\TradePool\Features\SupplyHeadroom\Actions\RecordHeadroomAction;
use Modules\TradePool\Features\SupplyHeadroom\Data\HeadroomEntryData;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Support\AccessLinkContext;

class SubmitHeadroomViaLinkAction
{
    use AsAction;

    public function __construct(private readonly RecordHeadroomAction $record) {}

    /**
     * @param  array<string, array{availability?: ?string, available_qty?: mixed, valid_until?: ?string}>  $entries  keyed by trade_product_profiles.uuid
     */
    public function handle(TradeAccessLink $link, array $entries, Request $request): int
    {
        $profiles = TradeProductProfile::query()
            ->where('ocop_subject_id', $link->ocop_subject_id)
            ->where('is_listed', true)
            ->whereIn('uuid', array_keys($entries))
            ->with('latestHeadroom')
            ->get();

        $context = AccessLinkContext::properties($link, $request);

        return DB::transaction(function () use ($profiles, $entries, $link, $context) {
            $saved = 0;

            foreach ($profiles as $profile) {
                $entry = $entries[$profile->uuid];

                if (blank($entry['availability'] ?? null)) {
                    continue;
                }

                $data = HeadroomEntryData::from([
                    'availability' => $entry['availability'],
                    'available_qty' => filled($entry['available_qty'] ?? null) ? (float) $entry['available_qty'] : null,
                    'valid_until' => $entry['valid_until'] ?? null,
                ]);

                if ($this->isUnchanged($profile, $data)) {
                    continue;
                }

                $this->record->handle($profile, $data, HeadroomSource::SUPPLIER_LINK, HeadroomDataQuality::ESTIMATED, $link, $context);
                $saved++;
            }

            $link->forceFill([
                'last_used_at' => now(),
                'use_count' => $link->use_count + 1,
            ])->save();

            return $saved;
        });
    }

    private function isUnchanged(TradeProductProfile $profile, HeadroomEntryData $data): bool
    {
        $latest = $profile->latestHeadroom;

        return $latest !== null
            && $latest->created_at->isToday()
            && $latest->availability->value === $data->availability
            && (float) $latest->available_qty === (float) $data->available_qty
            && $latest->valid_until?->toDateString() === $data->valid_until;
    }
}

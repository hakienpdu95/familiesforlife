<?php

namespace Modules\TradePool\Features\WholesalePricing\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\PriceBasis;
use Modules\TradePool\Features\WholesalePricing\Data\PriceTierData;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\WholesalePriceTier;

class ReplacePriceTiersAction
{
    use AsAction;

    /** @param array<int, PriceTierData> $tiers */
    public function handle(TradeProductProfile $profile, array $tiers, PriceBasis $basis, ?string $effectiveFrom = null): void
    {
        $tiers = collect($tiers)->sortBy('min_qty')->values();
        $this->assertNoOverlap($tiers->all());

        $from = $effectiveFrom ? Carbon::parse($effectiveFrom)->startOfDay() : now()->startOfDay();

        DB::transaction(function () use ($profile, $tiers, $basis, $from): void {
            WholesalePriceTier::query()
                ->where('ocop_product_id', $profile->ocop_product_id)
                ->whereNull('effective_to')
                ->lockForUpdate()
                ->get()
                ->each(function (WholesalePriceTier $tier) use ($from): void {
                    $end = $from->copy()->subDay();
                    $tier->update(['effective_to' => $end->lt($tier->effective_from) ? $tier->effective_from : $end]);
                });

            foreach ($tiers as $tier) {
                WholesalePriceTier::create([
                    'ocop_product_id' => $profile->ocop_product_id,
                    'min_qty' => $tier->min_qty,
                    'max_qty' => $tier->max_qty,
                    'unit_price' => $tier->unit_price,
                    'price_basis' => $basis,
                    'effective_from' => $from->toDateString(),
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }

    /** @param array<int, PriceTierData> $tiers */
    private function assertNoOverlap(array $tiers): void
    {
        $previousMax = null;

        foreach ($tiers as $index => $tier) {
            if ($tier->max_qty !== null && $tier->max_qty < $tier->min_qty) {
                throw ValidationException::withMessages(["tiers.$index.max_qty" => __('Số lượng tối đa phải lớn hơn hoặc bằng số lượng tối thiểu.')]);
            }

            if ($index > 0 && ($previousMax === null || $tier->min_qty <= $previousMax)) {
                throw ValidationException::withMessages(["tiers.$index.min_qty" => __('Các bậc giá không được chồng khoảng số lượng.')]);
            }

            $previousMax = $tier->max_qty;
        }
    }
}

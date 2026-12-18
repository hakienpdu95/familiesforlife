<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Features\SupplierOnboarding\Data\ProductProfileData;
use Modules\TradePool\Models\TradeProductProfile;

class UpsertProductProfileAction
{
    use AsAction;

    private const UNIT_DAYS = ['hour' => 1 / 24, 'day' => 1, 'week' => 7, 'month' => 30, 'year' => 365];

    public function handle(OcopProduct $product, ProductProfileData $data): TradeProductProfile
    {
        if ($product->ocop_subject_id === null) {
            throw ValidationException::withMessages(['ocop_product_id' => __('Sản phẩm chưa gắn với chủ thể OCOP.')]);
        }

        $months = collect($data->season_months)->map(fn ($m) => (int) $m)->filter(fn ($m) => $m >= 1 && $m <= 12)->unique()->sort()->values()->all();

        $attributes = [
            ...$data->toArray(),
            'season_months' => count($months) === 12 ? null : ($months ?: null),
            'shelf_life_days' => $data->shelf_life_days ?? self::shelfLifeDaysFrom($product),
            'ocop_subject_id' => $product->ocop_subject_id,
        ];

        $profile = TradeProductProfile::withTrashed()->firstOrNew(['ocop_product_id' => $product->id]);

        if ($profile->trashed()) {
            $profile->restore();
        }

        $profile->fill($attributes);
        $profile->exists ? $profile->updated_by = auth()->id() : $profile->created_by = auth()->id();
        $profile->save();

        return $profile;
    }

    public static function shelfLifeDaysFrom(OcopProduct $product): ?int
    {
        $value = (int) $product->shelf_life_value;
        $factor = self::UNIT_DAYS[$product->shelf_life_unit] ?? null;

        return $value > 0 && $factor !== null ? max(1, (int) floor($value * $factor)) : null;
    }
}

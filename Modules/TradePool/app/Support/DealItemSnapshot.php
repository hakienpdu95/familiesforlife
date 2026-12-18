<?php

namespace Modules\TradePool\Support;

use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Models\WholesalePriceTier;

class DealItemSnapshot
{
    /** @return array<string, mixed> */
    public static function capture(OcopProduct $product): array
    {
        $product->loadMissing('ocopSubject');
        $subject = $product->ocopSubject;

        $profile = TradeProductProfile::query()
            ->where('ocop_product_id', $product->id)
            ->with('currentPriceTiers')
            ->first();

        $supplier = TradeSupplierProfile::query()->where('ocop_subject_id', $product->ocop_subject_id)->first();

        return [
            'product_name' => $product->name,
            'subject_display_name' => $subject?->name,
            'province_name' => $subject?->province_name,
            'ocop_star' => $product->star_rating ?? $subject?->ocop_star,
            'ocop_cert_expiry' => $subject?->ocop_cert_expiry?->toDateString(),
            'food_safety_cert_expiry' => $supplier?->food_safety_cert_expiry?->toDateString(),
            'pack_spec' => $profile?->pack_spec,
            'unit' => $profile?->unit,
            'moq' => $profile?->moq !== null ? (float) $profile->moq : null,
            'price_tiers' => $profile
                ? $profile->currentPriceTiers->map(fn (WholesalePriceTier $tier) => [
                    'min_qty' => (float) $tier->min_qty,
                    'max_qty' => $tier->max_qty !== null ? (float) $tier->max_qty : null,
                    'unit_price' => (float) $tier->unit_price,
                    'price_basis' => $tier->price_basis->value,
                ])->values()->all()
                : [],
            'captured_at' => now()->toIso8601String(),
        ];
    }
}

<?php

namespace Modules\TradePool\Features\Quotes\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeQuote;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Models\WholesalePriceTier;
use Modules\TradePool\Support\DocumentCode;

class CreateQuoteAction
{
    use AsAction;

    /** @param array<string, float> $quantities keyed by trade_product_profiles.uuid */
    public function handle(BuyerProfile $buyer, array $quantities, ?string $terms = null, ?int $validDays = null): TradeQuote
    {
        if (! $buyer->isVerified()) {
            throw ValidationException::withMessages(['buyer_profile_id' => __('Chỉ xuất báo giá cho bên mua đã xác minh.')]);
        }

        $quantities = array_filter($quantities, fn ($qty) => (float) $qty > 0);

        if ($quantities === []) {
            throw ValidationException::withMessages(['quantities' => __('Chọn ít nhất một sản phẩm và nhập số lượng.')]);
        }

        $eligibleSubjectIds = TradeSupplierProfile::where('eligibility', SupplierEligibility::ELIGIBLE)->pluck('ocop_subject_id');

        $profiles = TradeProductProfile::query()
            ->whereIn('uuid', array_keys($quantities))
            ->where('is_listed', true)
            ->whereIn('ocop_subject_id', $eligibleSubjectIds)
            ->with(['ocopProduct:id,name,star_rating', 'ocopSubject:id,name,province_name,ocop_star', 'currentPriceTiers'])
            ->get();

        $errors = [];
        $items = [];

        foreach ($profiles as $profile) {
            $qty = (float) $quantities[$profile->uuid];
            if ($profile->moq !== null && $qty < (float) $profile->moq) {
                $errors["quantities.{$profile->uuid}"] = __('":name" có đơn tối thiểu :moq.', ['name' => $profile->ocopProduct->name, 'moq' => (float) $profile->moq]);

                continue;
            }

            $tier = $profile->currentPriceTiers->first(fn (WholesalePriceTier $t) => $t->covers($qty));

            if ($tier === null) {
                $errors["quantities.{$profile->uuid}"] = __('":name" chưa có bậc giá cho số lượng :qty.', ['name' => $profile->ocopProduct->name, 'qty' => $qty]);

                continue;
            }

            $items[] = [
                'product_profile_uuid' => $profile->uuid,
                'ocop_product_id' => $profile->ocop_product_id,
                'ocop_subject_id' => $profile->ocop_subject_id,
                'product_name' => $profile->ocopProduct->name,
                'subject_display_name' => $profile->ocopSubject->name,
                'province_name' => $profile->ocopSubject->province_name,
                'ocop_star' => $profile->ocopProduct->star_rating ?? $profile->ocopSubject->ocop_star,
                'pack_spec' => $profile->pack_spec,
                'unit' => $profile->unit,
                'moq' => $profile->moq !== null ? (float) $profile->moq : null,
                'lead_time_days' => $profile->lead_time_days,
                'quantity' => $qty,
                'unit_price' => (float) $tier->unit_price,
                'price_basis' => $tier->price_basis->value,
                'tier_min_qty' => (float) $tier->min_qty,
                'tier_max_qty' => $tier->max_qty !== null ? (float) $tier->max_qty : null,
                'line_total' => round($qty * (float) $tier->unit_price, 2),
            ];
        }

        if ($profiles->count() !== count($quantities)) {
            $errors['quantities'] = __('Có sản phẩm không còn niêm yết hoặc cơ sở chưa đủ điều kiện.');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(fn () => TradeQuote::create([
            'code' => DocumentCode::next('trade_quotes', 'BG'),
            'buyer_profile_id' => $buyer->id,
            'items' => $items,
            'valid_until' => now()->addDays($validDays ?? (int) config('tradepool.quote_valid_days', 14))->toDateString(),
            'total_amount' => collect($items)->sum('line_total'),
            'terms' => $terms,
            'created_by' => auth()->id(),
        ]));
    }
}

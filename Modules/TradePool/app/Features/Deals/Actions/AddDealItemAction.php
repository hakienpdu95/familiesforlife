<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Support\DealItemSnapshot;

class AddDealItemAction
{
    use AsAction;

    public function __construct(private readonly RefreshDealStatusAction $refreshStatus) {}

    public function handle(Deal $deal, OcopProduct $product, ?float $agreedUnitPrice = null, ?float $successFeeRate = null): DealItem
    {
        $eligible = TradeSupplierProfile::query()
            ->where('ocop_subject_id', $product->ocop_subject_id)
            ->where('eligibility', SupplierEligibility::ELIGIBLE)
            ->exists();

        if (! $eligible) {
            throw ValidationException::withMessages(['ocop_product_id' => __('":name" thuộc cơ sở chưa đủ điều kiện Trade-Pool.', ['name' => $product->name])]);
        }

        $profile = TradeProductProfile::query()->where('ocop_product_id', $product->id)->first();

        if ($profile === null) {
            throw ValidationException::withMessages(['ocop_product_id' => __('":name" chưa khai báo thông tin B2B.', ['name' => $product->name])]);
        }

        $product->loadMissing('ocopSubject');

        $duplicate = $deal->activeItems()->where('ocop_product_id', $product->id)->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['ocop_product_id' => __('":name" đã có trong thương vụ.', ['name' => $product->name])]);
        }

        return DB::transaction(function () use ($deal, $product, $profile, $agreedUnitPrice, $successFeeRate) {
            $item = DealItem::create([
                'deal_id' => $deal->id,
                'ocop_subject_id' => $product->ocop_subject_id,
                'ocop_product_id' => $product->id,
                'snapshot' => DealItemSnapshot::capture($product),
                'agreed_unit_price' => $agreedUnitPrice,
                'success_fee_rate' => $successFeeRate,
                'unit' => $profile->unit,
                'stage' => DealStage::PROPOSED,
                'created_by' => auth()->id(),
            ]);

            $this->refreshStatus->handle($deal);

            return $item;
        });
    }
}

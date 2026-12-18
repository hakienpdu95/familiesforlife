<?php

namespace Modules\TradePool\Features\WholesalePricing\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\PriceBasis;
use Modules\TradePool\Features\WholesalePricing\Actions\ReplacePriceTiersAction;
use Modules\TradePool\Features\WholesalePricing\Data\PriceTierData;
use Modules\TradePool\Features\WholesalePricing\Http\Requests\PriceTiersRequest;
use Modules\TradePool\Models\TradeProductProfile;

class PriceTierAdminController extends Controller
{
    public function store(PriceTiersRequest $request, OcopProduct $product, ReplacePriceTiersAction $action): RedirectResponse
    {
        $profile = TradeProductProfile::where('ocop_product_id', $product->id)->firstOrFail();
        $validated = $request->validated();

        $action->handle(
            $profile,
            array_map(fn (array $tier) => PriceTierData::from([
                'min_qty' => (float) $tier['min_qty'],
                'max_qty' => filled($tier['max_qty'] ?? null) ? (float) $tier['max_qty'] : null,
                'unit_price' => (float) $tier['unit_price'],
            ]), array_values($validated['tiers'])),
            PriceBasis::from($validated['price_basis']),
            $validated['effective_from'] ?? null,
        );

        return back()->with('success', __('Đã cập nhật bảng giá sỉ. Bảng giá cũ được lưu vào lịch sử.'));
    }
}

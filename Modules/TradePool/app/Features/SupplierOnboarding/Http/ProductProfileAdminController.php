<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Enums\HeadroomDataQuality;
use Modules\TradePool\Enums\PriceBasis;
use Modules\TradePool\Enums\StorageClass;
use Modules\TradePool\Features\SupplierOnboarding\Actions\UpsertProductProfileAction;
use Modules\TradePool\Features\SupplierOnboarding\Data\ProductProfileData;
use Modules\TradePool\Features\SupplierOnboarding\Http\Requests\ProductProfileRequest;
use Modules\TradePool\Features\SupplyHeadroom\Http\Resources\HeadroomHistoryResource;
use Modules\TradePool\Features\SupplyHeadroom\Queries\ListHeadroomHistoryHandler;
use Modules\TradePool\Features\SupplyHeadroom\Queries\ListHeadroomHistoryQuery;
use Modules\TradePool\Features\WholesalePricing\Queries\ListPriceHistoryHandler;
use Modules\TradePool\Features\WholesalePricing\Queries\ListPriceHistoryQuery;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Support\HeadroomStateResolver;
use Modules\TradePool\Support\PriceBasisVisibility;

class ProductProfileAdminController extends Controller
{
    public function edit(
        OcopProduct $product,
        ListHeadroomHistoryHandler $headrooms,
        ListPriceHistoryHandler $prices,
    ): View {
        $supplier = TradeSupplierProfile::where('ocop_subject_id', $product->ocop_subject_id)->firstOrFail();
        $profile = TradeProductProfile::where('ocop_product_id', $product->id)->with(['latestHeadroom', 'currentPriceTiers'])->first();

        return view('tradepool::admin.products.edit', [
            'product' => $product->load('ocopSubject:id,name'),
            'supplier' => $supplier,
            'profile' => $profile,
            'suggestedShelfLifeDays' => UpsertProductProfileAction::shelfLifeDaysFrom($product),
            'state' => HeadroomStateResolver::resolve($profile?->latestHeadroom),
            'historyRows' => $profile ? HeadroomHistoryResource::collection($headrooms->handle(new ListHeadroomHistoryQuery($product->id)))->resolve() : [],
            'priceHistory' => $profile && auth()->user()->can('trade-pool.view-prices') ? $prices->handle(new ListPriceHistoryQuery($product->id)) : collect(),
            'storageClasses' => StorageClass::cases(),
            'availabilities' => HeadroomAvailability::cases(),
            'qualities' => HeadroomDataQuality::cases(),
            'priceBases' => PriceBasis::cases(),
            'showPriceBasis' => PriceBasisVisibility::visible(),
        ]);
    }

    public function update(ProductProfileRequest $request, OcopProduct $product, UpsertProductProfileAction $action): RedirectResponse
    {
        abort_unless(TradeSupplierProfile::where('ocop_subject_id', $product->ocop_subject_id)->exists(), 404);

        $action->handle($product, ProductProfileData::from($request->validated()));

        return back()->with('success', __('Đã lưu thông tin B2B của sản phẩm.'));
    }
}

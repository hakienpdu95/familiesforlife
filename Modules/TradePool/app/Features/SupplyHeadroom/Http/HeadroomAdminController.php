<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Modules\Ocop\Models\OcopCategory;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\HeadroomDataQuality;
use Modules\TradePool\Enums\HeadroomSource;
use Modules\TradePool\Enums\HeadroomState;
use Modules\TradePool\Features\SupplyHeadroom\Actions\RecordHeadroomAction;
use Modules\TradePool\Features\SupplyHeadroom\Data\HeadroomEntryData;
use Modules\TradePool\Features\SupplyHeadroom\Http\Requests\HeadroomEntryRequest;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Support\HeadroomStateResolver;

class HeadroomAdminController extends Controller
{
    public function index(): View
    {
        return view('tradepool::admin.headroom.index', [
            'states' => HeadroomState::options(),
            'provinces' => Province::where('is_active', true)->orderBy('name')->pluck('name', 'province_code')->all(),
            'categoryTree' => OcopCategory::flatTree(),
            'staleDays' => HeadroomStateResolver::staleDays(),
        ]);
    }

    public function store(HeadroomEntryRequest $request, OcopProduct $product, RecordHeadroomAction $action): RedirectResponse
    {
        $profile = TradeProductProfile::where('ocop_product_id', $product->id)->firstOrFail();
        $validated = $request->validated();

        $action->handle(
            $profile,
            HeadroomEntryData::from(Arr::except($validated, ['data_quality'])),
            HeadroomSource::ADMIN,
            HeadroomDataQuality::from($validated['data_quality']),
        );

        return back()->with('success', __('Đã ghi nhận dư địa mới.'));
    }
}

<?php

namespace Modules\TradePool\Features\Deals\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Enums\DealStatus;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Features\Deals\Actions\CreateDealAction;
use Modules\TradePool\Features\Deals\Actions\UpdateDealAction;
use Modules\TradePool\Features\Deals\Data\DealData;
use Modules\TradePool\Features\Deals\Http\Requests\DealRequest;
use Modules\TradePool\Features\Deals\Http\Resources\DealItemRowResource;
use Modules\TradePool\Features\Deals\Queries\CountDealsByStatusHandler;
use Modules\TradePool\Features\Deals\Queries\CountDealsByStatusQuery;
use Modules\TradePool\Features\Deals\Queries\GetDealFormOptionsHandler;
use Modules\TradePool\Features\Deals\Queries\GetDealFormOptionsQuery;
use Modules\TradePool\Features\Deals\Queries\GetDealOverviewHandler;
use Modules\TradePool\Features\Deals\Queries\GetDealOverviewQuery;
use Modules\TradePool\Features\Deals\Queries\ListDealableProductsHandler;
use Modules\TradePool\Features\Deals\Queries\ListDealableProductsQuery;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\TradeQuote;

class DealAdminController extends Controller
{
    public function index(CountDealsByStatusHandler $counts, GetDealFormOptionsHandler $options): View
    {
        return view('tradepool::admin.deals.index', [
            'pipeline' => $counts->handle(new CountDealsByStatusQuery),
            'statuses' => DealStatus::options(),
            'owners' => $options->handle(new GetDealFormOptionsQuery)['owners'],
        ]);
    }

    public function create(Request $request, GetDealFormOptionsHandler $options, ListDealableProductsHandler $products): View
    {
        $buyers = BuyerProfile::where('status', BuyerStatus::VERIFIED)->orderBy('organization_name')->get(['id', 'organization_name']);

        return view('tradepool::admin.deals.create', [
            ...$options->handle(new GetDealFormOptionsQuery),
            'buyers' => $buyers,
            'quotes' => TradeQuote::query()
                ->whereIn('buyer_profile_id', $buyers->pluck('id'))
                ->latest()
                ->limit(300)
                ->get(['id', 'code', 'buyer_profile_id', 'total_amount', 'created_at']),
            'productOptions' => $products->handle(new ListDealableProductsQuery),
            'selectedQuote' => $request->filled('quote') ? TradeQuote::where('uuid', $request->string('quote'))->first() : null,
            'defaultFeeRate' => (float) config('tradepool.success_fee_rate', 5.00),
        ]);
    }

    public function store(DealRequest $request, CreateDealAction $action): RedirectResponse
    {
        $buyer = BuyerProfile::findOrFail($request->integer('buyer_profile_id'));
        $quote = $request->filled('trade_quote_id') ? TradeQuote::findOrFail($request->integer('trade_quote_id')) : null;

        $deal = $action->handle($buyer, DealData::from($request->dealAttributes()), $quote, array_map('intval', $request->input('product_ids', [])));

        return redirect()->route('backend.trade-pool.deals.show', $deal)
            ->with('success', __('Đã mở thương vụ :code.', ['code' => $deal->code]));
    }

    public function show(Request $request, Deal $deal, GetDealOverviewHandler $handler, GetDealFormOptionsHandler $options): View
    {
        $overview = $handler->handle(new GetDealOverviewQuery($deal));

        return view('tradepool::admin.deals.show', [
            ...$overview,
            ...$options->handle(new GetDealFormOptionsQuery),
            'itemRows' => DealItemRowResource::collection($overview['deal']->items)->resolve($request),
            'dropReasons' => DropReason::options(),
            'defaultFeeRate' => (float) config('tradepool.success_fee_rate', 5.00),
        ]);
    }

    public function update(DealRequest $request, Deal $deal, UpdateDealAction $action): RedirectResponse
    {
        $action->handle($deal, DealData::from($request->dealAttributes()));

        return back()->with('success', __('Đã lưu thương vụ.'));
    }
}

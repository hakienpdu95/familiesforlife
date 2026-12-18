<?php

namespace Modules\TradePool\Features\Deals\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\FollowupBlocker;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\PaymentStatus;
use Modules\TradePool\Features\Deals\Actions\AddDealItemAction;
use Modules\TradePool\Features\Deals\Actions\DropDealItemAction;
use Modules\TradePool\Features\Deals\Actions\ReplaceDealItemAction;
use Modules\TradePool\Features\Deals\Actions\UpdateDealItemAction;
use Modules\TradePool\Features\Deals\Data\DealItemData;
use Modules\TradePool\Features\Deals\Http\Requests\AddDealItemRequest;
use Modules\TradePool\Features\Deals\Http\Requests\DealItemRequest;
use Modules\TradePool\Features\Deals\Http\Requests\DropDealItemRequest;
use Modules\TradePool\Features\Deals\Queries\GetDealItemDetailHandler;
use Modules\TradePool\Features\Deals\Queries\GetDealItemDetailQuery;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\DealItem;

class DealItemAdminController extends Controller
{
    public function store(AddDealItemRequest $request, Deal $deal, AddDealItemAction $action): RedirectResponse
    {
        $item = $action->handle(
            $deal,
            OcopProduct::findOrFail($request->integer('ocop_product_id')),
            $request->filled('agreed_unit_price') ? (float) $request->input('agreed_unit_price') : null,
            $request->filled('success_fee_rate') ? (float) $request->input('success_fee_rate') : null,
        );

        return back()->with('success', __('Đã thêm :name vào thương vụ.', ['name' => $item->productName()]));
    }

    public function show(DealItem $item, GetDealItemDetailHandler $handler): View
    {
        return view('tradepool::admin.deals.item', [
            ...$handler->handle(new GetDealItemDetailQuery($item)),
            'milestoneTypes' => MilestoneType::options(),
            'deliveryStatuses' => DeliveryStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'decisions' => ConfirmationDecision::options(),
            'blockers' => FollowupBlocker::options(),
            'dropReasons' => DropReason::options(),
            'parties' => AccessLinkParty::cases(),
            'channels' => AccessLinkChannel::cases(),
        ]);
    }

    public function update(DealItemRequest $request, DealItem $item, UpdateDealItemAction $action): RedirectResponse
    {
        $action->handle($item, DealItemData::from($request->validated()));

        return back()->with('success', __('Đã lưu hạng mục.'));
    }

    public function drop(DropDealItemRequest $request, DealItem $item, DropDealItemAction $action): RedirectResponse
    {
        $action->handle($item, DropReason::from($request->input('dropped_reason')), $request->input('dropped_note'));

        return back()->with('success', __('Đã dừng hạng mục.'));
    }

    public function replace(AddDealItemRequest $request, DealItem $item, ReplaceDealItemAction $action): RedirectResponse
    {
        $newItem = $action->handle(
            $item,
            OcopProduct::findOrFail($request->integer('ocop_product_id')),
            DropReason::from($request->input('dropped_reason')),
            $request->input('dropped_note'),
            $request->filled('agreed_unit_price') ? (float) $request->input('agreed_unit_price') : null,
        );

        return redirect()->route('backend.trade-pool.deal-items.show', $newItem)
            ->with('success', __('Đã thay bằng :name.', ['name' => $newItem->productName()]));
    }
}

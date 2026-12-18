<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Features\Milestones\Actions\RecordMilestoneAction;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Models\DealItem;

class ReplaceDealItemAction
{
    use AsAction;

    public function __construct(
        private readonly AddDealItemAction $addItem,
        private readonly RecordMilestoneAction $recordMilestone,
        private readonly DropDealItemAction $dropItem,
    ) {}

    public function handle(DealItem $item, OcopProduct $replacement, DropReason $reason, ?string $note = null, ?float $agreedUnitPrice = null): DealItem
    {
        $item->loadMissing('deal');

        if ($item->stage->isClosed()) {
            throw ValidationException::withMessages(['ocop_product_id' => __('Hạng mục đã đóng.')]);
        }

        if ($replacement->id === $item->ocop_product_id) {
            throw ValidationException::withMessages(['ocop_product_id' => __('Chọn sản phẩm của cơ sở dự phòng khác với hạng mục hiện tại.')]);
        }

        return DB::transaction(function () use ($item, $replacement, $reason, $note, $agreedUnitPrice) {
            $newItem = $this->addItem->handle($item->deal, $replacement, $agreedUnitPrice ?? ($item->agreed_unit_price !== null ? (float) $item->agreed_unit_price : null), $item->success_fee_rate !== null ? (float) $item->success_fee_rate : null);

            $this->recordMilestone->handle($newItem, MilestoneData::from([
                'type' => MilestoneType::AGREEMENT->value,
                'occurred_on' => now()->toDateString(),
                'note' => __('Thay thế cho :name (:subject).', ['name' => $item->productName(), 'subject' => $item->subjectName()]),
            ]));

            $this->dropItem->handle($item, $reason, $note, DealStage::REPLACED, $newItem);

            return $newItem->refresh();
        });
    }
}

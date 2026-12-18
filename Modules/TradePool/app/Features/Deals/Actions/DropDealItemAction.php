<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Features\Followups\Actions\ScheduleFollowupsAction;
use Modules\TradePool\Features\Reliability\Actions\ComputeSupplierReliabilityAction;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Support\HeadroomStateResolver;

class DropDealItemAction
{
    use AsAction;

    public function __construct(
        private readonly ScheduleFollowupsAction $scheduleFollowups,
        private readonly RefreshDealStatusAction $refreshStatus,
    ) {}

    public function handle(DealItem $item, DropReason $reason, ?string $note = null, DealStage $stage = DealStage::DROPPED, ?DealItem $replacement = null): DealItem
    {
        $item->loadMissing(['deal', 'productProfile.latestHeadroom']);

        if ($item->stage->isClosed()) {
            throw ValidationException::withMessages(['dropped_reason' => __('Hạng mục đã đóng.')]);
        }

        return DB::transaction(function () use ($item, $reason, $note, $stage, $replacement) {
            $item->fill([
                'stage' => $stage,
                'dropped_reason' => $reason,
                'dropped_note' => $note,
                'replaced_by_item_id' => $replacement?->id,
                'dropped_at' => now(),
                'dropped_while_available' => $reason === DropReason::OUT_OF_SEASON ? $this->reportedAvailable($item) : null,
                'updated_by' => auth()->id(),
            ])->save();

            $this->scheduleFollowups->handle($item);
            $this->refreshStatus->handle($item->deal);

            ComputeSupplierReliabilityAction::afterCommit($item->ocop_subject_id);

            return $item;
        });
    }

    private function reportedAvailable(DealItem $item): bool
    {
        $latest = $item->productProfile?->latestHeadroom;

        return $latest !== null
            && ! HeadroomStateResolver::isStale($latest)
            && in_array($latest->availability, [HeadroomAvailability::AVAILABLE, HeadroomAvailability::LOW], true);
    }
}

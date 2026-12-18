<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Features\Deals\Actions\SyncDealItemStageAction;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Features\Milestones\Support\MilestoneAttributes;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\MilestoneConfirmation;

class RecordMilestoneAction
{
    use AsAction;

    public function __construct(
        private readonly StoreMilestoneMediaAction $storeMedia,
        private readonly RecomputeMilestoneTrustAction $recomputeTrust,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $evidence
     * @param  array<int, UploadedFile>  $photos
     */
    public function handle(DealItem $item, MilestoneData $data, array $evidence = [], array $photos = []): DealMilestone
    {
        if ($item->stage->isClosed()) {
            throw ValidationException::withMessages(['type' => __('Hạng mục đã đóng, không ghi thêm mốc.')]);
        }

        $type = MilestoneType::from($data->type);

        return DB::transaction(function () use ($item, $type, $data, $evidence, $photos) {
            $milestone = DealMilestone::create([
                ...MilestoneAttributes::from($item, $type, $data),
                'deal_item_id' => $item->id,
                'type' => $type,
                'trust_level' => TrustLevel::ADMIN_ENTERED,
                'recorded_by' => auth()->id(),
            ]);

            MilestoneConfirmation::create([
                'deal_milestone_id' => $milestone->id,
                'party' => ConfirmationParty::ADMIN,
                'user_id' => auth()->id(),
                'decision' => ConfirmationDecision::CONFIRMED,
                'confirmed_qty' => $milestone->delivered_qty ?? $milestone->ordered_qty,
                'confirmed_amount' => $milestone->paid_amount ?? $milestone->amount,
            ]);

            $this->storeMedia->handle($milestone, $evidence, $photos);
            $this->recomputeTrust->handle($milestone);
            SyncDealItemStageAction::make()->handle($item->refresh());

            return $milestone;
        });
    }
}

<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Features\Deals\Actions\SyncDealItemStageAction;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Features\Milestones\Support\MilestoneAttributes;
use Modules\TradePool\Models\DealMilestone;

class UpdateMilestoneAction
{
    use AsAction;

    private const MATERIAL_FIELDS = ['occurred_on', 'ordered_qty', 'delivered_qty', 'rejected_qty', 'amount', 'paid_amount', 'delivery_status', 'payment_status'];

    public function __construct(
        private readonly StoreMilestoneMediaAction $storeMedia,
        private readonly RecomputeMilestoneTrustAction $recomputeTrust,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $evidence
     * @param  array<int, UploadedFile>  $photos
     * @return array{milestone: DealMilestone, confirmations_reset: int}
     */
    public function handle(DealMilestone $milestone, MilestoneData $data, array $evidence = [], array $photos = []): array
    {
        $item = $milestone->loadMissing('dealItem')->dealItem;

        return DB::transaction(function () use ($milestone, $item, $data, $evidence, $photos) {
            $milestone->fill(MilestoneAttributes::from($item, $milestone->type, $data));
            $material = $milestone->isDirty(self::MATERIAL_FIELDS);
            $milestone->save();

            $reset = 0;

            if ($material) {
                $milestone->confirmations()
                    ->whereIn('party', [ConfirmationParty::BUYER, ConfirmationParty::SUPPLIER])
                    ->get()
                    ->each(function ($confirmation) use (&$reset): void {
                        $confirmation->delete();
                        $reset++;
                    });

                $milestone->confirmations()->where('party', ConfirmationParty::ADMIN)->update([
                    'confirmed_qty' => $milestone->delivered_qty ?? $milestone->ordered_qty,
                    'confirmed_amount' => $milestone->paid_amount ?? $milestone->amount,
                    'user_id' => auth()->id(),
                ]);
            }

            $this->storeMedia->handle($milestone, $evidence, $photos);
            $this->recomputeTrust->handle($milestone->refresh());
            SyncDealItemStageAction::make()->handle($item->refresh());

            return ['milestone' => $milestone, 'confirmations_reset' => $reset];
        });
    }
}

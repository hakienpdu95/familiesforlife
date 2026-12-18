<?php

namespace Modules\TradePool\Features\Followups\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\FollowupCheckpoint;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\TradeAccessLink;

class ScheduleFollowupsAction
{
    use AsAction;

    public function handle(DealItem $item): void
    {
        if ($item->stage->isClosed()) {
            $this->closeOpen($item, FollowupStatus::SKIPPED);

            return;
        }

        if ($item->first_trial_order_on === null) {
            $item->followups()->where('status', FollowupStatus::SCHEDULED)->get()->each->delete();

            return;
        }

        foreach (FollowupCheckpoint::cases() as $checkpoint) {
            $followup = DealFollowup::firstOrNew(['deal_item_id' => $item->id, 'checkpoint' => $checkpoint]);

            if ($followup->exists && $followup->status !== FollowupStatus::SCHEDULED) {
                continue;
            }

            $followup->fill([
                'due_on' => $item->first_trial_order_on->copy()->addDays($checkpoint->days())->toDateString(),
                'status' => FollowupStatus::SCHEDULED,
            ])->save();
        }
    }

    private function closeOpen(DealItem $item, FollowupStatus $status): void
    {
        $open = $item->followups()->open()->get();

        if ($open->isEmpty()) {
            return;
        }

        TradeAccessLink::query()->whereIn('deal_followup_id', $open->pluck('id'))->active()->update(['revoked_at' => now()]);
        $open->each(fn (DealFollowup $followup) => $followup->update(['status' => $status]));
    }
}

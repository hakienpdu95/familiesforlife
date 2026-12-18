<?php

namespace Modules\TradePool\Features\Followups\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\TradeAccessLink;

class SkipFollowupAction
{
    use AsAction;

    public function handle(DealFollowup $followup, string $note): DealFollowup
    {
        if (! $followup->status->isOpen()) {
            throw ValidationException::withMessages(['note' => __('Chỉ bỏ qua được mốc đang mở.')]);
        }

        TradeAccessLink::query()->where('deal_followup_id', $followup->id)->active()->update(['revoked_at' => now()]);

        $followup->update([
            'status' => FollowupStatus::SKIPPED,
            'blocker_note' => $note,
            'answered_by' => auth()->id(),
            'answered_at' => now(),
        ]);

        return $followup;
    }
}

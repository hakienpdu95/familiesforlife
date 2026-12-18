<?php

namespace Modules\TradePool\Features\Followups\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\FollowupBlocker;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Support\DealNotifier;

class AnswerFollowupAction
{
    use AsAction;

    /** @param array{ip?: ?string, user_agent?: ?string, access_link_id?: int} $context */
    public function handle(
        DealFollowup $followup,
        ConfirmationParty $party,
        bool $reordered,
        ?string $blocker = null,
        ?string $note = null,
        ?TradeAccessLink $link = null,
        array $context = [],
    ): DealFollowup {
        $followup->loadMissing('dealItem');

        if ($followup->status === FollowupStatus::SKIPPED || $followup->dealItem->stage->isClosed()) {
            throw ValidationException::withMessages(['reordered' => __('Mốc theo dõi này đã đóng.')]);
        }

        if ($followup->status === FollowupStatus::SCHEDULED && $party !== ConfirmationParty::ADMIN) {
            throw ValidationException::withMessages(['reordered' => __('Mốc theo dõi chưa đến hạn.')]);
        }

        if (! $reordered && blank($blocker)) {
            throw ValidationException::withMessages(['blocker' => __('Chọn lý do chưa tái đặt.')]);
        }

        $followup->fill([
            'status' => FollowupStatus::ANSWERED,
            'answered_at' => now(),
            'reordered' => $reordered,
            'blocker' => $reordered ? null : FollowupBlocker::from((string) $blocker),
            'blocker_note' => $note,
            'answered_by_party' => $party,
            'answered_by' => $link ? null : auth()->id(),
            'access_link_id' => $link?->id,
        ]);

        if (! $reordered && $party !== ConfirmationParty::ADMIN) {
            DealNotifier::followupBlocker($followup);
        }

        if ($context === []) {
            $followup->save();

            return $followup;
        }

        $followup->disableLogging();
        $followup->save();
        $followup->enableLogging();

        activity()
            ->performedOn($followup)
            ->event('updated')
            ->withProperties(['attributes' => $followup->only(['status', 'reordered', 'blocker', 'blocker_note', 'answered_by_party']), ...$context])
            ->log('answered');

        return $followup;
    }
}

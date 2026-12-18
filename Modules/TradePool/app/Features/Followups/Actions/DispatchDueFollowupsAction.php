<?php

namespace Modules\TradePool\Features\Followups\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Features\AccessLinks\Actions\IssueDealLinkAction;
use Modules\TradePool\Models\DealFollowup;

class DispatchDueFollowupsAction
{
    use AsAction;

    public function __construct(private readonly IssueDealLinkAction $issueLink) {}

    /** @return array{sent: int, call_queue: int, overdue: int} */
    public function handle(bool $dryRun = false): array
    {
        $due = DealFollowup::query()
            ->where('status', FollowupStatus::SCHEDULED)
            ->whereDate('due_on', '<=', now()->toDateString())
            ->whereHas('dealItem', fn ($q) => $q->whereNotIn('stage', [DealStage::DROPPED, DealStage::REPLACED]))
            ->with('dealItem.deal.buyerProfile')
            ->get();

        $staleBefore = now()->subDays((int) config('tradepool.followup_answer_days', 7));
        $stale = DealFollowup::query()->where('status', FollowupStatus::SENT)->where('sent_at', '<=', $staleBefore);

        $result = ['sent' => 0, 'call_queue' => 0, 'overdue' => $dryRun ? $stale->count() : 0];

        foreach ($due as $followup) {
            $delivered = 0;

            foreach ([AccessLinkParty::BUYER, AccessLinkParty::SUPPLIER] as $party) {
                if ($dryRun) {
                    continue;
                }

                try {
                    $this->issueLink->handle($followup, $party, AccessLinkChannel::EMAIL);
                    $delivered++;
                } catch (ValidationException) {
                }
            }

            if ($dryRun) {
                $result['sent']++;

                continue;
            }

            $followup->update($delivered > 0
                ? ['status' => FollowupStatus::SENT, 'sent_at' => now()]
                : ['status' => FollowupStatus::OVERDUE]);

            $delivered > 0 ? $result['sent']++ : $result['call_queue']++;
        }

        if (! $dryRun) {
            $result['overdue'] = $stale->get()->each(fn (DealFollowup $f) => $f->update(['status' => FollowupStatus::OVERDUE]))->count();
        }

        return $result;
    }
}

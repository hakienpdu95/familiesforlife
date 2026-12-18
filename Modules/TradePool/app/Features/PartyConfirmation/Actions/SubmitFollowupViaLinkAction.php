<?php

namespace Modules\TradePool\Features\PartyConfirmation\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Features\Followups\Actions\AnswerFollowupAction;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Support\AccessLinkContext;

class SubmitFollowupViaLinkAction
{
    use AsAction;

    public function __construct(private readonly AnswerFollowupAction $answer) {}

    public function handle(TradeAccessLink $link, bool $reordered, ?string $blocker, ?string $note, Request $request): DealFollowup
    {
        return DB::transaction(function () use ($link, $reordered, $blocker, $note, $request) {
            $followup = $this->answer->handle(
                $link->followup,
                ConfirmationParty::fromLinkParty($link->party),
                $reordered,
                $blocker,
                $note,
                $link,
                AccessLinkContext::properties($link, $request),
            );

            $link->forceFill(['last_used_at' => now(), 'use_count' => $link->use_count + 1])->save();

            return $followup;
        });
    }
}

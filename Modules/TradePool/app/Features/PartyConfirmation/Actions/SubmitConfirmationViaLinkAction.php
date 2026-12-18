<?php

namespace Modules\TradePool\Features\PartyConfirmation\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Features\Milestones\Actions\ConfirmMilestoneAction;
use Modules\TradePool\Features\Milestones\Data\ConfirmationData;
use Modules\TradePool\Models\MilestoneConfirmation;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Support\AccessLinkContext;

class SubmitConfirmationViaLinkAction
{
    use AsAction;

    public function __construct(private readonly ConfirmMilestoneAction $confirm) {}

    public function handle(TradeAccessLink $link, ConfirmationData $data, Request $request): MilestoneConfirmation
    {
        return DB::transaction(function () use ($link, $data, $request) {
            $confirmation = $this->confirm->handle(
                $link->milestone,
                ConfirmationParty::fromLinkParty($link->party),
                $data,
                $link,
                AccessLinkContext::properties($link, $request),
            );

            $link->forceFill(['last_used_at' => now(), 'use_count' => $link->use_count + 1])->save();

            return $confirmation;
        });
    }
}

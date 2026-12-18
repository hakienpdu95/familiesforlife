<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\MilestoneConfirmation;

class RecomputeMilestoneTrustAction
{
    use AsAction;

    public function handle(DealMilestone $milestone): TrustLevel
    {
        $confirmations = $milestone->confirmations()->get();

        $confirmed = fn (ConfirmationParty $party) => $confirmations->contains(
            fn (MilestoneConfirmation $c) => $c->party === $party && $c->decision === ConfirmationDecision::CONFIRMED
        );

        $level = match (true) {
            $confirmations->contains(fn (MilestoneConfirmation $c) => $c->decision === ConfirmationDecision::DISPUTED) => TrustLevel::DISPUTED,
            $confirmed(ConfirmationParty::BUYER) && $confirmed(ConfirmationParty::SUPPLIER) => TrustLevel::BOTH_CONFIRMED,
            $confirmed(ConfirmationParty::BUYER) => TrustLevel::BUYER_CONFIRMED,
            $milestone->getMedia(DealMilestone::EVIDENCE_COLLECTION)->isNotEmpty() => TrustLevel::EVIDENCED,
            default => TrustLevel::ADMIN_ENTERED,
        };

        if ($milestone->trust_level !== $level) {
            $milestone->forceFill(['trust_level' => $level])->save();
        }

        return $level;
    }
}

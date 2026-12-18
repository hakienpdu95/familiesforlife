<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Features\Milestones\Data\ConfirmationData;
use Modules\TradePool\Features\Reliability\Actions\ComputeSupplierReliabilityAction;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\MilestoneConfirmation;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Support\DealNotifier;

class ConfirmMilestoneAction
{
    use AsAction;

    public function __construct(private readonly RecomputeMilestoneTrustAction $recomputeTrust) {}

    /** @param array{ip?: ?string, user_agent?: ?string} $context */
    public function handle(
        DealMilestone $milestone,
        ConfirmationParty $party,
        ConfirmationData $data,
        ?TradeAccessLink $link = null,
        array $context = [],
    ): MilestoneConfirmation {
        $decision = ConfirmationDecision::from($data->decision);

        if ($decision === ConfirmationDecision::DISPUTED && blank($data->comment)) {
            throw ValidationException::withMessages(['comment' => __('Ghi rõ điểm sai lệch.')]);
        }

        $rating = $party === ConfirmationParty::BUYER && $milestone->type === MilestoneType::ORDER ? $data->quality_rating : null;

        $confirmation = DB::transaction(function () use ($milestone, $party, $data, $decision, $rating, $link, $context) {
            $confirmation = MilestoneConfirmation::updateOrCreate(
                ['deal_milestone_id' => $milestone->id, 'party' => $party],
                [
                    'user_id' => $link ? null : auth()->id(),
                    'access_link_id' => $link?->id,
                    'decision' => $decision,
                    'confirmed_qty' => $data->confirmed_qty,
                    'confirmed_amount' => $data->confirmed_amount,
                    'quality_rating' => $rating,
                    'comment' => $data->comment,
                    'ip' => $context['ip'] ?? null,
                    'user_agent' => $context['user_agent'] ?? null,
                ],
            );

            $this->recomputeTrust->handle($milestone);

            return $confirmation;
        });

        if ($decision === ConfirmationDecision::DISPUTED && $party !== ConfirmationParty::ADMIN) {
            DealNotifier::milestoneDisputed($milestone, $confirmation);
        }

        if ($party === ConfirmationParty::BUYER && $milestone->type === MilestoneType::ORDER) {
            $milestone->loadMissing('dealItem');
            ComputeSupplierReliabilityAction::afterCommit($milestone->dealItem->ocop_subject_id);
        }

        return $confirmation;
    }
}

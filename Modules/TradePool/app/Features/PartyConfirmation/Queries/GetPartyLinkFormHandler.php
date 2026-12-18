<?php

namespace Modules\TradePool\Features\PartyConfirmation\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\AccessLinkPurpose;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Models\DealItem;

class GetPartyLinkFormHandler implements QueryHandlerInterface
{
    /** @return array<string, mixed>|null */
    public function handle(QueryInterface $query): ?array
    {
        $link = $query->link;
        $isFollowup = $link->purpose === AccessLinkPurpose::FOLLOWUP_CHECK;
        $target = $isFollowup ? $link->followup : $link->milestone;

        /** @var DealItem|null $item */
        $item = $target?->dealItem;

        if ($target === null || $item === null || $item->stage->isClosed()) {
            return null;
        }

        $deal = $item->deal;
        $isBuyer = $link->party === AccessLinkParty::BUYER;

        $base = [
            'link' => $link,
            'isBuyer' => $isBuyer,
            'dealCode' => $deal->code,
            'productName' => $item->productName(),
            'unit' => $item->unit,
            'counterpartName' => $isBuyer ? $item->subjectName() : $deal->buyerProfile?->organization_name,
        ];

        if ($isFollowup) {
            $lastOrder = $item->orders()->get()->last();

            return [
                ...$base,
                'followup' => $target,
                'firstTrialOn' => $item->first_trial_order_on,
                'lastOrderOn' => $lastOrder?->occurred_on,
                'ordersCount' => $item->orders()->count(),
            ];
        }

        $target->loadMissing('confirmations');

        return [
            ...$base,
            'milestone' => $target,
            'isOrder' => $target->type === MilestoneType::ORDER,
            'existing' => $target->confirmationBy(ConfirmationParty::fromLinkParty($link->party)),
        ];
    }
}

<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\TradePool\Support\TradePoolRecipients;

class GetDealFormOptionsHandler implements QueryHandlerInterface
{
    /** @return array{owners: array<int, string>, campaignActivities: array<int, string>} */
    public function handle(QueryInterface $query): array
    {
        $owners = TradePoolRecipients::managersQuery()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $activities = CampaignActivity::query()
            ->orderByDesc('starts_on')
            ->limit(300)
            ->get(['id', 'title', 'starts_on'])
            ->mapWithKeys(fn (CampaignActivity $a) => [$a->id => trim(($a->starts_on ? format_date($a->starts_on).' · ' : '').$a->title)])
            ->all();

        return ['owners' => $owners, 'campaignActivities' => $activities];
    }
}

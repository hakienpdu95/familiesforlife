<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Enums\DealStatus;
use Modules\TradePool\Models\Deal;

class CountDealsByStatusHandler implements QueryHandlerInterface
{
    /** @return array<string, array{label: string, count: int}> */
    public function handle(QueryInterface $query): array
    {
        $counts = Deal::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $result = [];
        foreach (DealStatus::cases() as $status) {
            $result[$status->value] = ['label' => $status->label(), 'count' => (int) ($counts[$status->value] ?? 0)];
        }

        return $result;
    }
}

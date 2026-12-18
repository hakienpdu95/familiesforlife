<?php

namespace Modules\TradePool\Support;

use Illuminate\Support\Collection;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;

class DealMetrics
{
    /**
     * @param  Collection<int, DealItem>  $items  with milestones loaded
     * @return array{verified_revenue: float, unreconciled_revenue: float, fee_due: float, agreements: int, orders: int}
     */
    public static function summarize(Collection $items): array
    {
        $verified = 0.0;
        $unreconciled = 0.0;
        $fee = 0.0;
        $agreements = 0;
        $orders = 0;

        foreach ($items as $item) {
            foreach ($item->milestones as $milestone) {
                if ($milestone->type === MilestoneType::AGREEMENT) {
                    $agreements++;
                }

                if ($milestone->type !== MilestoneType::ORDER) {
                    continue;
                }

                $orders++;

                if (! self::isRevenueCandidate($milestone)) {
                    continue;
                }

                $paid = (float) $milestone->paid_amount;

                if ($milestone->trust_level->isVerified()) {
                    $verified += $paid;
                    $fee += $paid * $item->effectiveFeeRate() / 100;
                } else {
                    $unreconciled += $paid;
                }
            }
        }

        return [
            'verified_revenue' => round($verified, 2),
            'unreconciled_revenue' => round($unreconciled, 2),
            'fee_due' => round($fee, 2),
            'agreements' => $agreements,
            'orders' => $orders,
        ];
    }

    public static function isRevenueCandidate(DealMilestone $milestone): bool
    {
        return $milestone->type === MilestoneType::ORDER
            && $milestone->delivery_status?->countsAsDelivered() === true
            && $milestone->payment_status?->countsAsPaid() === true
            && $milestone->trust_level !== TrustLevel::DISPUTED;
    }
}

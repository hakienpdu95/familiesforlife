<?php

namespace Modules\TradePool\Features\Reliability\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Models\TradeSupplierProfile;

class ComputeSupplierReliabilityAction
{
    use AsAction;

    public static function afterCommit(int $subjectId): void
    {
        DB::afterCommit(fn () => static::make()->handle([$subjectId]));
    }

    /**
     * @param  array<int, int>|null  $subjectIds  null = every supplier profile
     * @return int number of profiles updated
     */
    public function handle(?array $subjectIds = null): int
    {
        $cfg = config('tradepool.reliability');
        $since = now()->subDays((int) $cfg['window_days'])->toDateString();

        $ratings = $this->ratings($since, $subjectIds);
        $deliveries = $this->deliveries($since, $subjectIds);
        $drops = $this->drops($since, $subjectIds);
        $now = now();
        $updated = 0;

        TradeSupplierProfile::query()
            ->when($subjectIds !== null, fn ($q) => $q->whereIn('ocop_subject_id', $subjectIds))
            ->select(['id', 'ocop_subject_id'])
            ->chunkById(500, function ($profiles) use ($ratings, $deliveries, $drops, $cfg, $now, &$updated) {
                foreach ($profiles as $profile) {
                    $sid = $profile->ocop_subject_id;
                    $breakdown = $this->score($ratings[$sid] ?? null, $deliveries[$sid] ?? null, (int) ($drops[$sid] ?? 0), $cfg);

                    TradeSupplierProfile::query()->whereKey($profile->id)->update([
                        'reliability_score' => $breakdown['score'],
                        'reliability_breakdown' => $breakdown['score'] === null ? null : json_encode($breakdown),
                        'reliability_computed_at' => $now,
                    ]);
                    $updated++;
                }
            });

        return $updated;
    }

    /**
     * @return array{score: float|null, ratings_count: int, rating_avg: float|null, base: float|null, orders_count: int, delivered_qty: float, rejected_qty: float, rejection_rate: float, rejection_penalty: float, drops_count: int, drop_penalty: float, window_days: int}
     */
    public function score(?object $rating, ?object $delivery, int $dropCount, array $cfg): array
    {
        $count = (int) ($rating->cnt ?? 0);
        $sum = (float) ($rating->total ?? 0);
        $orders = (int) ($delivery->orders ?? 0);
        $delivered = (float) ($delivery->delivered ?? 0);
        $rejected = (float) ($delivery->rejected ?? 0);

        $hasData = $count > 0 || $orders > 0 || $dropCount > 0;
        $priorMean = (float) $cfg['prior_mean'];
        $priorWeight = (float) $cfg['prior_weight'];
        $base = ($sum + $priorMean * $priorWeight) / ($count + $priorWeight);

        $rate = $delivered > 0 ? min(1.0, $rejected / $delivered) : 0.0;
        $rejectionPenalty = $rate * (float) $cfg['rejection_weight'];
        $dropPenalty = min((float) $cfg['max_drop_penalty'], $dropCount * (float) $cfg['drop_penalty']);

        return [
            'score' => $hasData ? round(max(0.0, min(5.0, $base - $rejectionPenalty - $dropPenalty)), 2) : null,
            'ratings_count' => $count,
            'rating_avg' => $count > 0 ? round($sum / $count, 2) : null,
            'base' => round($base, 2),
            'orders_count' => $orders,
            'delivered_qty' => $delivered,
            'rejected_qty' => $rejected,
            'rejection_rate' => round($rate, 4),
            'rejection_penalty' => round($rejectionPenalty, 2),
            'drops_count' => $dropCount,
            'drop_penalty' => round($dropPenalty, 2),
            'window_days' => (int) $cfg['window_days'],
        ];
    }

    private function ratings(string $since, ?array $subjectIds): array
    {
        return $this->orderMilestones($since, $subjectIds)
            ->join('milestone_confirmations as c', 'c.deal_milestone_id', '=', 'm.id')
            ->where('c.party', ConfirmationParty::BUYER->value)
            ->whereNotNull('c.quality_rating')
            ->groupBy('di.ocop_subject_id')
            ->selectRaw('di.ocop_subject_id as sid, COUNT(*) as cnt, SUM(c.quality_rating) as total')
            ->get()
            ->keyBy('sid')
            ->all();
    }

    private function deliveries(string $since, ?array $subjectIds): array
    {
        return $this->orderMilestones($since, $subjectIds)
            ->whereIn('m.delivery_status', [DeliveryStatus::DELIVERED->value, DeliveryStatus::PARTIALLY_DELIVERED->value])
            ->groupBy('di.ocop_subject_id')
            ->selectRaw('di.ocop_subject_id as sid, COUNT(*) as orders, COALESCE(SUM(m.delivered_qty), 0) as delivered, COALESCE(SUM(m.rejected_qty), 0) as rejected')
            ->get()
            ->keyBy('sid')
            ->all();
    }

    private function drops(string $since, ?array $subjectIds): array
    {
        return DB::table('deal_items')
            ->whereNull('deleted_at')
            ->where('dropped_at', '>=', $since)
            ->where(fn ($q) => $q->where('dropped_reason', DropReason::QUALITY->value)
                ->orWhere(fn ($q) => $q->where('dropped_reason', DropReason::OUT_OF_SEASON->value)->where('dropped_while_available', true)))
            ->when($subjectIds !== null, fn ($q) => $q->whereIn('ocop_subject_id', $subjectIds))
            ->groupBy('ocop_subject_id')
            ->pluck(DB::raw('COUNT(*)'), 'ocop_subject_id')
            ->all();
    }

    private function orderMilestones(string $since, ?array $subjectIds)
    {
        return DB::table('deal_milestones as m')
            ->join('deal_items as di', 'di.id', '=', 'm.deal_item_id')
            ->whereNull('m.deleted_at')
            ->whereNull('di.deleted_at')
            ->where('m.type', MilestoneType::ORDER->value)
            ->where('m.occurred_on', '>=', $since)
            ->when($subjectIds !== null, fn ($q) => $q->whereIn('di.ocop_subject_id', $subjectIds));
    }
}

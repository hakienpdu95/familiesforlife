<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Features\Followups\Actions\ScheduleFollowupsAction;
use Modules\TradePool\Features\Reliability\Actions\ComputeSupplierReliabilityAction;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Support\DealItemSnapshot;

class SyncDealItemStageAction
{
    use AsAction;

    public function __construct(
        private readonly ScheduleFollowupsAction $scheduleFollowups,
        private readonly RefreshDealStatusAction $refreshStatus,
    ) {}

    public function handle(DealItem $item): DealItem
    {
        $item->loadMissing(['deal', 'ocopProduct']);

        return DB::transaction(function () use ($item) {
            $milestones = $item->milestones()->get();
            $orders = $this->renumberOrders($milestones);

            if (! $item->stage->isClosed()) {
                $trial = $orders->first();
                $firstTrialOn = $trial?->occurred_on?->toDateString();
                $enteringTrial = $item->first_trial_order_on === null && $firstTrialOn !== null;

                $stage = $this->deriveStage($milestones, $orders);

                $item->fill([
                    'stage' => $stage,
                    'peak_stage' => $stage,
                    'first_trial_order_on' => $firstTrialOn,
                ]);

                if ($enteringTrial && $item->ocopProduct !== null) {
                    $item->snapshot = DealItemSnapshot::capture($item->ocopProduct);
                }

                $item->save();
            }

            $this->scheduleFollowups->handle($item);
            $this->refreshStatus->handle($item->deal);

            ComputeSupplierReliabilityAction::afterCommit($item->ocop_subject_id);

            return $item;
        });
    }

    /**
     * @param  Collection<int, DealMilestone>  $milestones
     * @return Collection<int, DealMilestone>
     */
    private function renumberOrders(Collection $milestones): Collection
    {
        $orders = $milestones
            ->filter(fn (DealMilestone $m) => $m->type === MilestoneType::ORDER)
            ->sortBy([fn ($a, $b) => $a->occurred_on <=> $b->occurred_on, fn ($a, $b) => $a->id <=> $b->id])
            ->values();

        foreach ($orders as $index => $order) {
            if ($order->order_seq !== $index + 1) {
                $order->forceFill(['order_seq' => $index + 1])->saveQuietly();
            }
        }

        return $orders;
    }

    /**
     * @param  Collection<int, DealMilestone>  $milestones
     * @param  Collection<int, DealMilestone>  $orders
     */
    private function deriveStage(Collection $milestones, Collection $orders): DealStage
    {
        $trial = $orders->first();

        if ($trial !== null) {
            return $this->orderStage($trial->occurred_on, $orders);
        }

        if ($milestones->contains(fn (DealMilestone $m) => $m->type === MilestoneType::AGREEMENT)) {
            return DealStage::AGREED;
        }

        if ($milestones->contains(fn (DealMilestone $m) => in_array($m->type, [MilestoneType::SAMPLE_SENT, MilestoneType::SAMPLE_FEEDBACK], true))) {
            return DealStage::SAMPLE_SENT;
        }

        return DealStage::PROPOSED;
    }

    /** @param Collection<int, DealMilestone> $orders */
    private function orderStage(Carbon $firstTrial, Collection $orders): DealStage
    {
        $grace = (int) config('tradepool.followup_grace_days', 7);
        $day30 = $firstTrial->copy()->addDays(30);
        $limit30 = $day30->copy()->addDays($grace);
        $limit90 = $firstTrial->copy()->addDays(90 + $grace);

        $repeats = $orders->slice(1)->reject(fn (DealMilestone $m) => $m->delivery_status === DeliveryStatus::FAILED);

        $late = $repeats->contains(fn (DealMilestone $m) => $m->occurred_on->gt($day30) && $m->occurred_on->lte($limit90));
        $early = $repeats->contains(fn (DealMilestone $m) => $m->occurred_on->gt($firstTrial) && $m->occurred_on->lte($limit30));
        $latestDelivered = $orders->last()?->delivery_status?->countsAsDelivered() === true;

        return match (true) {
            $late && $latestDelivered => DealStage::STABLE_90,
            $early || $late => DealStage::REPEAT_30,
            default => DealStage::TRIAL_ORDER,
        };
    }
}

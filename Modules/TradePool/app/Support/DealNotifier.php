<?php

namespace Modules\TradePool\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\MilestoneConfirmation;
use Modules\TradePool\Notifications\TradePoolNotification;

class DealNotifier
{
    public static function milestoneDisputed(DealMilestone $milestone, MilestoneConfirmation $confirmation): void
    {
        $milestone->loadMissing('dealItem.deal.buyerProfile', 'dealItem.ocopSubject');
        $item = $milestone->dealItem;

        $notification = new TradePoolNotification(
            type: TradePoolNotification::MILESTONE_DISPUTED,
            title: __(':deal — :party báo sai lệch mốc :type', [
                'deal' => $item->deal->code,
                'party' => $confirmation->party->label(),
                'type' => $milestone->type->label(),
            ]),
            body: __(':product (:supplier), mốc ngày :date — :comment', [
                'product' => $item->productName(),
                'supplier' => $item->subjectName(),
                'date' => format_date($milestone->occurred_on),
                'comment' => (string) $confirmation->comment,
            ]),
            url: route('backend.trade-pool.deal-items.show', $item),
            severity: 'error',
            meta: ['deal_item' => $item->uuid, 'milestone' => $milestone->uuid],
        );

        self::send($item->deal, $notification);
    }

    public static function followupBlocker(DealFollowup $followup): void
    {
        $followup->loadMissing('dealItem.deal');
        $item = $followup->dealItem;

        $notification = new TradePoolNotification(
            type: TradePoolNotification::FOLLOWUP_BLOCKER,
            title: __(':deal — chưa tái đặt hàng (:checkpoint)', [
                'deal' => $item->deal->code,
                'checkpoint' => $followup->checkpoint->label(),
            ]),
            body: trim(__(':product (:supplier): :blocker.', [
                'product' => $item->productName(),
                'supplier' => $item->subjectName(),
                'blocker' => $followup->blocker?->label(),
            ]).' '.(string) $followup->blocker_note),
            url: route('backend.trade-pool.deal-items.show', $item),
            severity: 'warning',
            meta: ['deal_item' => $item->uuid, 'followup' => $followup->uuid],
        );

        self::send($item->deal, $notification);
    }

    private static function send($deal, TradePoolNotification $notification): void
    {
        DB::afterCommit(function () use ($deal, $notification) {
            $recipients = TradePoolRecipients::forDeal($deal);

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, $notification);
            }
        });
    }
}

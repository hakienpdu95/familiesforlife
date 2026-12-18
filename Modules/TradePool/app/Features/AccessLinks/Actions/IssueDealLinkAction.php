<?php

namespace Modules\TradePool\Features\AccessLinks\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\AccessLinkPurpose;
use Modules\TradePool\Mail\DealLinkMail;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeSupplierProfile;

class IssueDealLinkAction
{
    use AsAction;

    /** @return array{link: TradeAccessLink, url: string} */
    public function handle(DealMilestone|DealFollowup $target, AccessLinkParty $party, AccessLinkChannel $channel, ?int $issuedBy = null): array
    {
        $target->loadMissing('dealItem.deal.buyerProfile');
        $item = $target->dealItem;
        $deal = $item->deal;

        if ($item->stage->isClosed()) {
            throw ValidationException::withMessages(['party' => __('Hạng mục đã đóng.')]);
        }

        [$email, $name] = $party === AccessLinkParty::BUYER
            ? [$deal->buyerProfile->email, $deal->buyerProfile->contact_name]
            : (function () use ($item) {
                $supplier = TradeSupplierProfile::where('ocop_subject_id', $item->ocop_subject_id)->first();

                return [$supplier?->contact_email, $supplier?->contact_name ?? $item->subjectName()];
            })();

        if ($channel === AccessLinkChannel::EMAIL && blank($email)) {
            throw ValidationException::withMessages(['channel' => __(':party chưa có email.', ['party' => $party->label()])]);
        }

        $purpose = $target instanceof DealFollowup ? AccessLinkPurpose::FOLLOWUP_CHECK : AccessLinkPurpose::MILESTONE_CONFIRM;
        $targetColumn = $target instanceof DealFollowup ? 'deal_followup_id' : 'deal_milestone_id';

        $link = DB::transaction(function () use ($purpose, $targetColumn, $target, $party, $item, $deal, $channel, $issuedBy) {
            TradeAccessLink::query()
                ->where('purpose', $purpose)
                ->where($targetColumn, $target->id)
                ->where('party', $party)
                ->active()
                ->update(['revoked_at' => now()]);

            return TradeAccessLink::create([
                'purpose' => $purpose,
                'party' => $party,
                'ocop_subject_id' => $party === AccessLinkParty::SUPPLIER ? $item->ocop_subject_id : null,
                'buyer_profile_id' => $party === AccessLinkParty::BUYER ? $deal->buyer_profile_id : null,
                $targetColumn => $target->id,
                'expires_at' => now()->addDays((int) config('tradepool.link_ttl_days', 7)),
                'sent_via' => $channel,
                'created_by' => $issuedBy ?? auth()->id(),
            ]);
        });

        $url = IssueAccessLinkAction::showUrl($link);

        if ($channel === AccessLinkChannel::EMAIL) {
            Mail::to($email)->queue(new DealLinkMail($purpose, (string) $name, $item->productName(), $deal->code, $url, $link->expires_at));
        }

        return ['link' => $link, 'url' => $url];
    }
}

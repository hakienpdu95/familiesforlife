<?php

namespace Modules\TradePool\Features\AccessLinks\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\AccessLinkPurpose;
use Modules\TradePool\Mail\HeadroomUpdateLinkMail;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeSupplierProfile;

class IssueAccessLinkAction
{
    use AsAction;

    /** @return array{link: TradeAccessLink, url: string} */
    public function handle(TradeSupplierProfile $profile, AccessLinkChannel $channel, ?int $issuedBy = null): array
    {
        if ($channel === AccessLinkChannel::EMAIL && blank($profile->contact_email)) {
            throw ValidationException::withMessages(['channel' => __('Cơ sở chưa có email liên hệ.')]);
        }

        $link = DB::transaction(function () use ($profile, $channel, $issuedBy) {
            TradeAccessLink::query()
                ->where('purpose', AccessLinkPurpose::HEADROOM_UPDATE)
                ->where('ocop_subject_id', $profile->ocop_subject_id)
                ->active()
                ->update(['revoked_at' => now()]);

            return TradeAccessLink::create([
                'purpose' => AccessLinkPurpose::HEADROOM_UPDATE,
                'party' => AccessLinkParty::SUPPLIER,
                'ocop_subject_id' => $profile->ocop_subject_id,
                'expires_at' => now()->addDays((int) config('tradepool.link_ttl_days', 7)),
                'sent_via' => $channel,
                'created_by' => $issuedBy ?? auth()->id(),
            ]);
        });

        $url = self::showUrl($link);

        if ($channel === AccessLinkChannel::EMAIL) {
            Mail::to($profile->contact_email)->queue(new HeadroomUpdateLinkMail($profile, $url, $link->expires_at));
        }

        $profile->forceFill(['last_reminded_at' => now()])->saveQuietly();

        return ['link' => $link, 'url' => $url];
    }

    public static function showUrl(TradeAccessLink $link): string
    {
        return URL::temporarySignedRoute('trade-pool.link.show', $link->expires_at, ['link' => $link->uuid]);
    }

    public static function storeUrl(TradeAccessLink $link): string
    {
        return URL::temporarySignedRoute('trade-pool.link.store', $link->expires_at, ['link' => $link->uuid]);
    }
}

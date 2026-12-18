<?php

namespace Modules\TradePool\Features\AccessLinks\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\TradeAccessLink;

class RevokeAccessLinkAction
{
    use AsAction;

    public function handle(TradeAccessLink $link): void
    {
        if ($link->revoked_at === null) {
            $link->update(['revoked_at' => now()]);

            activity()->performedOn($link)->event('revoked')->log('revoked');
        }
    }
}

<?php

namespace Modules\TradePool\Support;

use Illuminate\Http\Request;
use Modules\TradePool\Models\TradeAccessLink;

class AccessLinkContext
{
    /** @return array{ip: ?string, user_agent: ?string, access_link_id: int} */
    public static function properties(TradeAccessLink $link, Request $request): array
    {
        return [
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'access_link_id' => $link->id,
        ];
    }
}

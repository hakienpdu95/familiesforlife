<?php

namespace Modules\TradePool\Support;

use Illuminate\Support\Facades\DB;

class DemoData
{
    public const SLUG_PREFIX = 'demo-tp-';

    public const EMAIL_DOMAIN = '@demo-tradepool.test';

    /** @return array<int, int> */
    public static function subjectIds(): array
    {
        return DB::table('ocop_subjects')->where('slug', 'like', self::SLUG_PREFIX.'%')->pluck('id')->all();
    }

    /** @return array<int, int> */
    public static function buyerIds(): array
    {
        return DB::table('buyer_profiles')->where('email', 'like', '%'.self::EMAIL_DOMAIN)->pluck('id')->all();
    }

    public static function exists(): bool
    {
        return self::subjectIds() !== [] || self::buyerIds() !== [];
    }
}

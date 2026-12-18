<?php

namespace Modules\TradePool\Support;

use Illuminate\Support\Facades\DB;

class DocumentCode
{
    public static function next(string $table, string $prefix): string
    {
        $year = now()->year;
        $base = "{$prefix}-{$year}-";

        $last = DB::table($table)->where('code', 'like', $base.'%')->lockForUpdate()->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

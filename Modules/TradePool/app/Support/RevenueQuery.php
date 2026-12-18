<?php

namespace Modules\TradePool\Support;

use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\PaymentStatus;
use Modules\TradePool\Enums\TrustLevel;

class RevenueQuery
{
    public static function candidateCondition(string $m = 'm'): string
    {
        return "{$m}.type = '".MilestoneType::ORDER->value."'"
            ." AND {$m}.delivery_status IN (".self::list(array_filter(DeliveryStatus::cases(), fn (DeliveryStatus $s) => $s->countsAsDelivered())).')'
            ." AND {$m}.payment_status IN (".self::list(array_filter(PaymentStatus::cases(), fn (PaymentStatus $s) => $s->countsAsPaid())).')';
    }

    public static function verifiedSum(string $m = 'm'): string
    {
        return 'COALESCE(SUM(CASE WHEN '.self::candidateCondition($m)." AND {$m}.trust_level IN (".self::list(self::verifiedLevels()).") THEN {$m}.paid_amount ELSE 0 END), 0)";
    }

    public static function unreconciledSum(string $m = 'm'): string
    {
        return 'COALESCE(SUM(CASE WHEN '.self::candidateCondition($m)." AND {$m}.trust_level IN (".self::list(self::unreconciledLevels()).") THEN {$m}.paid_amount ELSE 0 END), 0)";
    }

    public static function feeSum(string $m = 'm', string $item = 'di', string $deal = 'd'): string
    {
        $default = (float) config('tradepool.success_fee_rate', 5);

        return 'COALESCE(SUM(CASE WHEN '.self::candidateCondition($m)." AND {$m}.trust_level IN (".self::list(self::verifiedLevels()).')'
            ." THEN {$m}.paid_amount * COALESCE({$item}.success_fee_rate, {$deal}.success_fee_rate, {$default}) / 100 ELSE 0 END), 0)";
    }

    /** @return array<int, TrustLevel> */
    public static function verifiedLevels(): array
    {
        return array_values(array_filter(TrustLevel::cases(), fn (TrustLevel $t) => $t->isVerified()));
    }

    /** @return array<int, TrustLevel> */
    public static function unreconciledLevels(): array
    {
        return array_values(array_filter(TrustLevel::cases(), fn (TrustLevel $t) => ! $t->isVerified() && $t !== TrustLevel::DISPUTED));
    }

    /** @param  array<int, \BackedEnum>  $cases */
    private static function list(array $cases): string
    {
        return implode(',', array_map(fn (\BackedEnum $c) => "'".$c->value."'", $cases));
    }
}

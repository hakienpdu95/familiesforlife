<?php

namespace Modules\TradePool\Support;

use Modules\TradePool\Enums\BuyerType;

class BuyerAnonymizer
{
    /**
     * @param  object{organization_name: string, buyer_type: string, outlet_count: int|null, province_name: string|null, allow_public_reference: bool|int}  $buyer
     */
    public static function label(object $buyer): string
    {
        $type = BuyerType::tryFrom((string) $buyer->buyer_type)?->label() ?? BuyerType::OTHER->label();
        $parts = [$type];

        if ($buyer->outlet_count) {
            $parts[] = __('quy mô :size', ['size' => self::outletBucket((int) $buyer->outlet_count)]);
        }

        if ($buyer->province_name) {
            $parts[] = __('tại :province', ['province' => $buyer->province_name]);
        }

        return implode(' ', $parts);
    }

    public static function typeLabel(string $buyerType): string
    {
        return __(':type (gộp)', ['type' => BuyerType::tryFrom($buyerType)?->label() ?? BuyerType::OTHER->label()]);
    }

    public static function outletBucket(int $count): string
    {
        $buckets = (array) config('tradepool.report.outlet_buckets', [1, 5, 20]);
        $lower = 1;

        foreach ($buckets as $upper) {
            if ($count <= $upper) {
                return $lower === $upper
                    ? __(':count điểm bán', ['count' => $upper])
                    : __(':from–:to điểm bán', ['from' => $lower, 'to' => $upper]);
            }
            $lower = $upper + 1;
        }

        return __('trên :count điểm bán', ['count' => end($buckets)]);
    }

    /**
     * Gộp các nhóm có ít hơn min_group_size bên mua lên cấp loại bên mua, rồi lên "Bên mua khác".
     * Bên mua đồng ý công khai (allow_public_reference) đứng riêng bằng tên thật.
     *
     * @param  iterable<int, object>  $buyers  each: organization_name, buyer_type, outlet_count, province_name, allow_public_reference + numeric metrics
     * @param  array<int, string>  $metrics
     * @return array<int, array<string, mixed>>
     */
    public static function group(iterable $buyers, array $metrics): array
    {
        $min = (int) config('tradepool.report.min_group_size', 3);
        $named = [];
        $byLabel = [];

        foreach ($buyers as $buyer) {
            if ($buyer->allow_public_reference) {
                $named[] = self::row($buyer->organization_name, [$buyer], $metrics, true);

                continue;
            }
            $byLabel[self::label($buyer)][] = $buyer;
        }

        $rows = [];
        $byType = [];

        foreach ($byLabel as $label => $members) {
            if (count($members) >= $min) {
                $rows[] = self::row($label, $members, $metrics);
            } else {
                foreach ($members as $member) {
                    $byType[(string) $member->buyer_type][] = $member;
                }
            }
        }

        $rest = [];

        foreach ($byType as $type => $members) {
            if (count($members) >= $min) {
                $rows[] = self::row(self::typeLabel($type), $members, $metrics);
            } else {
                array_push($rest, ...$members);
            }
        }

        if ($rest !== []) {
            $rows[] = self::row(__('Bên mua khác (gộp để bảo mật)'), $rest, $metrics);
        }

        usort($rows, fn ($a, $b) => ($b[$metrics[0]] ?? 0) <=> ($a[$metrics[0]] ?? 0));

        return [...$named, ...$rows];
    }

    /** @param  array<int, object>  $members */
    private static function row(string $label, array $members, array $metrics, bool $public = false): array
    {
        $row = ['label' => $label, 'buyers' => count($members), 'public' => $public];

        foreach ($metrics as $metric) {
            $row[$metric] = array_sum(array_map(fn ($m) => (float) ($m->{$metric} ?? 0), $members));
        }

        return $row;
    }
}

<?php

namespace Modules\ProvinceShowcase\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Models\CampaignActivity;

class ActivityPeriods
{
    public static function months(CampaignActivity $a): array
    {
        $precision = $a->date_precision ?? ActivityDatePrecision::Unknown;

        if (! $a->starts_on || in_array($precision, [ActivityDatePrecision::Year, ActivityDatePrecision::Unknown], true)) {
            return [];
        }

        $cursor = CarbonImmutable::parse($a->starts_on)->startOfMonth();
        $end = CarbonImmutable::parse($a->ends_on ?? $a->starts_on)->startOfMonth();
        $out = [];
        while ($cursor->lte($end) && count($out) < 24) {
            $out[] = $cursor->format('Y-m');
            $cursor = $cursor->addMonth();
        }

        return $out;
    }

    public static function quarters(array $months): array
    {
        return array_values(array_unique(array_map(fn ($m) => self::quarterOf($m), $months)));
    }

    public static function quarterOf(string $month): string
    {
        [$y, $m] = array_map('intval', explode('-', $month));

        return $y.'-Q'.intdiv($m - 1, 3) + 1;
    }

    public static function isFuzzy(CampaignActivity $a): bool
    {
        return $a->date_precision === ActivityDatePrecision::Quarter
            || str_contains(mb_strtolower((string) $a->time_label), 'dự kiến');
    }

    public static function monthLabel(CarbonInterface $month, bool $withYear): string
    {
        return $withYear ? __('T:m/:y', ['m' => $month->month, 'y' => $month->format('y')]) : __('T:m', ['m' => $month->month]);
    }

    public static function quarterLabel(string $key): string
    {
        [$y, $q] = explode('-Q', $key);

        return __('Quý :q/:y', ['q' => ['I', 'II', 'III', 'IV'][(int) $q - 1], 'y' => substr($y, 2)]);
    }
}

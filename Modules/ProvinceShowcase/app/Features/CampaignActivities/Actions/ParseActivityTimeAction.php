<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;

class ParseActivityTimeAction
{
    use AsAction;

    private const ROMAN = ['iv' => 4, 'iii' => 3, 'ii' => 2, 'i' => 1];

    public function handle(?string $label, int $defaultYear): array
    {
        $empty = ['starts_on' => null, 'ends_on' => null, 'date_precision' => ActivityDatePrecision::Unknown->value, 'is_lunar' => false];
        $text = mb_strtolower(trim((string) $label));

        if ($text === '') {
            return $empty;
        }

        if (str_contains($text, 'âm lịch') || str_contains($text, 'tháng giêng') || str_contains($text, 'rằm')) {
            return [...$empty, 'is_lunar' => true];
        }

        $year = preg_match('/(20\d{2})/u', $text, $m) ? (int) $m[1] : $defaultYear;

        if (preg_match('/(\d{1,2})\s*\/\s*(\d{1,2})\s*\/\s*(20\d{2})/u', $text, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $start = CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1]);
            $end = $start;

            if (preg_match('/(\d{1,2})\s*-\s*(\d{1,2})\s*\/\s*(\d{1,2})\s*\/\s*20\d{2}/u', $text, $r) && checkdate((int) $r[3], (int) $r[1], $year)) {
                $start = CarbonImmutable::create($year, (int) $r[3], (int) $r[1]);
                $end = CarbonImmutable::create($year, (int) $r[3], (int) $r[2]);
            }

            return $this->result($start, $end, ActivityDatePrecision::Day);
        }

        if (preg_match_all('/quý\s*(iv|iii|ii|i)\b/u', $text, $m)) {
            $quarters = array_map(fn ($r) => self::ROMAN[$r], $m[1]);
            $start = CarbonImmutable::create($year, (min($quarters) - 1) * 3 + 1, 1);
            $end = CarbonImmutable::create($year, max($quarters) * 3, 1)->endOfMonth();

            return $this->result($start, $end, ActivityDatePrecision::Quarter);
        }

        if (preg_match_all('/tháng\s*(\d{1,2})(?:\s*-\s*(\d{1,2}))?/u', $text, $m, PREG_SET_ORDER)) {
            $months = [];
            foreach ($m as $match) {
                $months[] = (int) $match[1];
                if (! empty($match[2])) {
                    $months[] = (int) $match[2];
                }
            }
            $months = array_filter($months, fn ($v) => $v >= 1 && $v <= 12);

            if ($months) {
                return $this->result(
                    CarbonImmutable::create($year, min($months), 1),
                    CarbonImmutable::create($year, max($months), 1)->endOfMonth(),
                    ActivityDatePrecision::Month,
                );
            }
        }

        if (str_contains($text, 'cả năm') || preg_match('/^năm\s*20\d{2}$/u', $text)) {
            return $this->result(CarbonImmutable::create($year, 1, 1), CarbonImmutable::create($year, 12, 31), ActivityDatePrecision::Year);
        }

        return $empty;
    }

    private function result(CarbonImmutable $start, CarbonImmutable $end, ActivityDatePrecision $precision): array
    {
        return [
            'starts_on' => $start->toDateString(),
            'ends_on' => $end->toDateString(),
            'date_precision' => $precision->value,
            'is_lunar' => false,
        ];
    }
}

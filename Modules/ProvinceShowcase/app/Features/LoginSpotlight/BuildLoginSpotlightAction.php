<?php

namespace Modules\ProvinceShowcase\Features\LoginSpotlight;

use Illuminate\Support\Carbon;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Modules\ProvinceShowcase\Support\ProvinceTabColor;

class BuildLoginSpotlightAction
{
    use AsAction;

    public function handle(ProvinceCampaign $campaign, ?Carbon $today = null): array
    {
        $today ??= now()->startOfDay();
        $english = app()->getLocale() === 'en';
        $palette = $campaign->resolvedPalette();

        $name = $english && filled($campaign->name_en) ? $campaign->name_en : $campaign->name_vi;
        $theme = $english && filled($campaign->theme_en) ? $campaign->theme_en : $campaign->theme_vi;
        $altName = $english ? null : $campaign->name_en;

        return [
            'badge' => $campaign->badge,
            'name' => $name,
            'alt_name' => $altName !== $name ? $altName : null,
            'theme' => $theme,
            'intro' => $campaign->intro,
            'logo_url' => $campaign->logoUrl(),
            'logo_width' => $campaign->logo_width ?: 480,
            'logo_height' => $campaign->logo_height ?: 360,
            'palette' => $palette,
            'style' => $this->style($palette),
            'stats' => collect($campaign->stats ?? [])->map(fn (array $s) => [
                'label' => $s['label'] ?? '',
                'value' => $s['value'] ?? '',
                'kind' => ($s['kind'] ?? 'actual') === 'target' ? __('Mục tiêu') : __('Ước đạt'),
            ])->all(),
            'milestones' => $this->milestones($campaign->milestones ?? [], $today),
            'legal_reference' => $campaign->legal_reference,
            'legal_url' => $campaign->legal_url,
            'directing_agencies' => $campaign->directing_agencies,
            'source_note' => $campaign->source_note,
        ];
    }

    private function milestones(array $items, Carbon $today): array
    {
        $limit = (int) config('provinceshowcase.campaign_upcoming_milestones', 3);

        $rows = collect($items)
            ->filter(fn ($m) => is_array($m) && filled($m['title'] ?? null) && filled($m['starts_on'] ?? null))
            ->map(function (array $m) {
                $start = Carbon::parse($m['starts_on'])->startOfDay();
                $end = filled($m['ends_on'] ?? null) ? Carbon::parse($m['ends_on'])->startOfDay() : $start;

                return $m + ['_start' => $start, '_end' => $end];
            })
            ->sortBy('_start')
            ->values();

        $upcoming = $rows->filter(fn ($m) => $m['_end']->gte($today))->take($limit);
        $selected = $upcoming->isNotEmpty() ? $upcoming : $rows->slice(-$limit);

        return $selected->map(fn (array $m) => [
            'date' => filled($m['date_label'] ?? null)
                ? $m['date_label']
                : ($m['_end']->equalTo($m['_start']) ? format_date($m['_start']) : format_date($m['_start']).' – '.format_date($m['_end'])),
            'title' => $m['title'],
            'venue' => $m['venue'] ?? null,
            'host' => $m['host'] ?? null,
            'tentative' => (bool) ($m['is_tentative'] ?? false),
            'ongoing' => $m['_start']->lte($today) && $m['_end']->gte($today),
            'past' => $m['_end']->lt($today),
        ])->values()->all();
    }

    private function style(array $palette): string
    {
        $vars = [
            '--color-primary' => $palette['primary'],
            '--color-primary-content' => ProvinceTabColor::textColor($palette['primary']),
            '--brand-secondary' => $palette['secondary'],
            '--brand-accent' => $palette['accent'],
            '--brand-highlight' => $palette['highlight'],
            '--brand-surface' => $palette['surface'],
            '--brand-ink' => $palette['primary'],
        ];

        return collect($vars)->map(fn ($v, $k) => "{$k}: {$v}")->implode('; ');
    }
}

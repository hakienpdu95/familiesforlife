<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class ListProvinceCampaignsHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        /** @var ListProvinceCampaignsQuery $query */
        $today = now()->toDateString();

        return ProvinceCampaign::query()
            ->where('province_id', $query->provinceId)
            ->orderByDesc('year')
            ->get()
            ->map(function (ProvinceCampaign $c) use ($today) {
                $milestones = collect($c->milestones ?? [])->filter(fn ($m) => is_array($m) && filled($m['starts_on'] ?? null));

                return (object) [
                    'id' => $c->id,
                    'year' => $c->year,
                    'name' => $c->name_vi,
                    'theme' => $c->theme_vi,
                    'period' => $c->starts_on
                        ? format_date($c->starts_on).($c->ends_on ? ' – '.format_date($c->ends_on) : '')
                        : null,
                    'milestones_total' => $milestones->count(),
                    'milestones_upcoming' => $milestones->filter(fn ($m) => (($m['ends_on'] ?? null) ?: $m['starts_on']) >= $today)->count(),
                    'stats_total' => count($c->stats ?? []),
                    'logo_url' => $c->logoUrl(),
                    'primary' => $c->resolvedPalette()['primary'],
                    'surface' => $c->resolvedPalette()['surface'],
                    'is_spotlight' => $c->is_spotlight,
                    'is_running' => $c->starts_on && $c->starts_on->toDateString() <= $today && (! $c->ends_on || $c->ends_on->toDateString() >= $today),
                    'updated_at' => $c->updated_at,
                ];
            });
    }
}

<?php

namespace Modules\TradePool\Features\Reports\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Enums\TrustLevel;
use Modules\TradePool\Features\Reports\Data\ReportFilters;
use Modules\TradePool\Support\BuyerAnonymizer;
use Modules\TradePool\Support\HeadroomStateResolver;
use Modules\TradePool\Support\RevenueQuery;

/** spec/TradePool_Specification.md §8 */
class BuildTradeReportHandler implements QueryHandlerInterface
{
    private ReportFilters $f;

    public function handle(QueryInterface $query): array
    {
        $this->f = $query->filters;

        return [
            'filters' => $this->f,
            'summary' => $this->summary(),
            'funnel' => $this->funnel(),
            'repeat' => $this->repeatRates(),
            'freshness' => $this->freshness(),
            'monthly' => $this->monthly(),
            'suppliers' => $this->suppliers(),
            'campaigns' => $this->campaigns(),
            'buyerGroups' => $this->buyerGroups(),
            'generated_at' => now(),
        ];
    }

    private function items(): Builder
    {
        return DB::table('deal_items as di')
            ->join('deals as d', 'd.id', '=', 'di.deal_id')
            ->join('buyer_profiles as b', 'b.id', '=', 'd.buyer_profile_id')
            ->join('ocop_subjects as s', 's.id', '=', 'di.ocop_subject_id')
            ->whereNull('di.deleted_at')
            ->whereNull('d.deleted_at')
            ->when($this->f->provinceCode, fn ($q, $v) => $q->where('s.province_code', $v))
            ->when($this->f->campaignActivityId, fn ($q, $v) => $q->where('d.campaign_activity_id', $v))
            ->when($this->f->buyerType, fn ($q, $v) => $q->where('b.buyer_type', $v));
    }

    private function cohort(): Builder
    {
        return $this->items()->whereBetween('di.created_at', [$this->f->from, $this->f->to]);
    }

    private function milestones(): Builder
    {
        return $this->items()
            ->join('deal_milestones as m', 'm.deal_item_id', '=', 'di.id')
            ->whereNull('m.deleted_at')
            ->whereBetween('m.occurred_on', [$this->f->from->toDateString(), $this->f->to->toDateString()]);
    }

    private function revenueColumns(): string
    {
        return RevenueQuery::verifiedSum().' as verified, '.RevenueQuery::unreconciledSum().' as unreconciled, '.RevenueQuery::feeSum().' as fee';
    }

    private function summary(): array
    {
        $rev = $this->milestones()
            ->selectRaw($this->revenueColumns())
            ->selectRaw('COALESCE(SUM(CASE WHEN '.RevenueQuery::candidateCondition()." AND m.trust_level = '".TrustLevel::DISPUTED->value."' THEN m.paid_amount ELSE 0 END), 0) as disputed")
            ->selectRaw("SUM(CASE WHEN m.type = '".MilestoneType::ORDER->value."' THEN 1 ELSE 0 END) as orders")
            ->selectRaw("SUM(CASE WHEN m.type = '".MilestoneType::AGREEMENT->value."' THEN 1 ELSE 0 END) as agreements")
            ->first();

        $cohort = $this->cohort()
            ->selectRaw('COUNT(*) as items, COUNT(DISTINCT di.deal_id) as deals, COUNT(DISTINCT d.buyer_profile_id) as buyers, COUNT(DISTINCT di.ocop_subject_id) as suppliers')
            ->first();

        return [
            'verified' => (float) $rev->verified,
            'unreconciled' => (float) $rev->unreconciled,
            'disputed' => (float) $rev->disputed,
            'fee' => (float) $rev->fee,
            'orders' => (int) $rev->orders,
            'agreements' => (int) $rev->agreements,
            'items' => (int) $cohort->items,
            'deals' => (int) $cohort->deals,
            'buyers' => (int) $cohort->buyers,
            'suppliers' => (int) $cohort->suppliers,
        ];
    }

    private function funnel(): array
    {
        $byPeak = $this->cohort()->selectRaw('di.peak_stage, COUNT(*) as cnt')->groupBy('di.peak_stage')->pluck('cnt', 'peak_stage');
        $closed = $this->cohort()->whereIn('di.stage', [DealStage::DROPPED->value, DealStage::REPLACED->value])->count();
        $total = (int) $byPeak->sum();
        $rows = [];

        foreach (DealStage::pipeline() as $stage) {
            $reached = (int) $byPeak->filter(fn ($cnt, $peak) => (DealStage::tryFrom($peak)?->rank() ?? 0) >= $stage->rank())->sum();
            $rows[] = ['stage' => $stage->value, 'label' => $stage->label(), 'reached' => $reached];
        }

        $sampleBase = $rows[1]['reached'] ?? 0;

        foreach ($rows as $i => $row) {
            $rows[$i]['of_total'] = $total > 0 ? $row['reached'] / $total : null;
            $rows[$i]['of_sample'] = $i >= 1 && $sampleBase > 0 ? $row['reached'] / $sampleBase : null;
        }

        return ['total' => $total, 'closed' => $closed, 'rows' => $rows];
    }

    private function repeatRates(): array
    {
        $grace = (int) config('tradepool.followup_grace_days', 7);
        $result = [];

        foreach ([30 => DealStage::REPEAT_30, 90 => DealStage::STABLE_90] as $days => $target) {
            $cutoff = now()->subDays($days + $grace)->toDateString();
            $base = $this->items()
                ->whereNotNull('di.first_trial_order_on')
                ->whereBetween('di.first_trial_order_on', [$this->f->from->toDateString(), min($this->f->to->toDateString(), $cutoff)]);

            $eligible = (clone $base)->count();
            $hit = (clone $base)->whereIn('di.peak_stage', array_map(fn (DealStage $s) => $s->value, array_filter(DealStage::pipeline(), fn (DealStage $s) => $s->rank() >= $target->rank())))->count();

            $result[$days] = ['eligible' => $eligible, 'hit' => $hit, 'rate' => $eligible > 0 ? $hit / $eligible : null];
        }

        return $result;
    }

    private function freshness(): array
    {
        $since = now()->subDays(HeadroomStateResolver::staleDays());

        $base = DB::table('trade_product_profiles as pp')
            ->join('trade_supplier_profiles as sp', 'sp.ocop_subject_id', '=', 'pp.ocop_subject_id')
            ->join('ocop_subjects as s', 's.id', '=', 'pp.ocop_subject_id')
            ->whereNull('pp.deleted_at')
            ->whereNull('sp.deleted_at')
            ->where('pp.is_listed', true)
            ->where('sp.eligibility', SupplierEligibility::ELIGIBLE->value)
            ->when($this->f->provinceCode, fn ($q, $v) => $q->where('s.province_code', $v));

        $total = (clone $base)->count();
        $fresh = (clone $base)->whereExists(fn ($q) => $q->selectRaw('1')->from('supply_headrooms as h')
            ->whereColumn('h.ocop_product_id', 'pp.ocop_product_id')
            ->where('h.created_at', '>=', $since))->count();

        return ['total' => $total, 'fresh' => $fresh, 'rate' => $total > 0 ? $fresh / $total : null, 'days' => HeadroomStateResolver::staleDays()];
    }

    private function monthly(): array
    {
        $expr = DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', m.occurred_on)" : "DATE_FORMAT(m.occurred_on, '%Y-%m')";

        $rows = $this->milestones()
            ->selectRaw("{$expr} as ym, ".$this->revenueColumns())
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $out = [];
        $cursor = $this->f->from->copy()->startOfMonth();

        while ($cursor->lte($this->f->to) && count($out) < 36) {
            $key = $cursor->format('Y-m');
            $row = $rows[$key] ?? null;
            $out[] = ['month' => $cursor->format('m/Y'), 'verified' => (float) ($row->verified ?? 0), 'unreconciled' => (float) ($row->unreconciled ?? 0)];
            $cursor->addMonth();
        }

        return $out;
    }

    private function suppliers(): array
    {
        $revenue = $this->milestones()
            ->groupBy('di.ocop_subject_id')
            ->selectRaw('di.ocop_subject_id as sid, '.$this->revenueColumns())
            ->selectRaw('COUNT(DISTINCT CASE WHEN '.RevenueQuery::candidateCondition().' THEN d.buyer_profile_id END) as buyers')
            ->get()
            ->keyBy('sid');

        $stages = $this->cohort()
            ->groupBy('di.ocop_subject_id')
            ->selectRaw('di.ocop_subject_id as sid, COUNT(*) as items')
            ->selectRaw($this->reachedSql(DealStage::TRIAL_ORDER).' as trial')
            ->selectRaw($this->reachedSql(DealStage::REPEAT_30).' as repeat30')
            ->selectRaw($this->reachedSql(DealStage::STABLE_90).' as stable90')
            ->get()
            ->keyBy('sid');

        $ids = $revenue->keys()->merge($stages->keys())->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $subjects = DB::table('ocop_subjects as s')
            ->leftJoin('trade_supplier_profiles as sp', fn ($j) => $j->on('sp.ocop_subject_id', '=', 's.id')->whereNull('sp.deleted_at'))
            ->whereIn('s.id', $ids)
            ->get(['s.id', 's.name', 's.province_name', 's.ocop_star', 'sp.reliability_score'])
            ->keyBy('id');

        return $ids->map(function ($sid) use ($revenue, $stages, $subjects) {
            $r = $revenue[$sid] ?? null;
            $st = $stages[$sid] ?? null;
            $s = $subjects[$sid] ?? null;

            return [
                'name' => (string) ($s->name ?? '—'),
                'province' => (string) ($s->province_name ?? ''),
                'star' => $s->ocop_star ?? null,
                'reliability' => $s?->reliability_score === null ? null : (float) $s->reliability_score,
                'items' => (int) ($st->items ?? 0),
                'trial' => (int) ($st->trial ?? 0),
                'repeat30' => (int) ($st->repeat30 ?? 0),
                'stable90' => (int) ($st->stable90 ?? 0),
                'buyers' => (int) ($r->buyers ?? 0),
                'verified' => (float) ($r->verified ?? 0),
                'unreconciled' => (float) ($r->unreconciled ?? 0),
                'fee' => (float) ($r->fee ?? 0),
            ];
        })->sortByDesc('verified')->values()->all();
    }

    private function campaigns(): array
    {
        $stages = $this->cohort()
            ->whereNotNull('d.campaign_activity_id')
            ->groupBy('d.campaign_activity_id')
            ->selectRaw('d.campaign_activity_id as cid, COUNT(DISTINCT di.deal_id) as deals, COUNT(*) as items')
            ->selectRaw($this->reachedSql(DealStage::TRIAL_ORDER).' as trial')
            ->selectRaw($this->reachedSql(DealStage::REPEAT_30).' as repeat30')
            ->selectRaw($this->reachedSql(DealStage::STABLE_90).' as stable90')
            ->get()
            ->keyBy('cid');

        $revenue = $this->milestones()
            ->whereNotNull('d.campaign_activity_id')
            ->groupBy('d.campaign_activity_id')
            ->selectRaw('d.campaign_activity_id as cid, '.$this->revenueColumns())
            ->get()
            ->keyBy('cid');

        $ids = $stages->keys()->merge($revenue->keys())->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $activities = DB::table('campaign_activities')->whereIn('id', $ids)->get(['id', 'title', 'starts_on'])->keyBy('id');

        return $ids->map(fn ($cid) => [
            'title' => (string) ($activities[$cid]->title ?? '—'),
            'starts_on' => isset($activities[$cid]->starts_on) ? format_date($activities[$cid]->starts_on) : null,
            'deals' => (int) ($stages[$cid]->deals ?? 0),
            'items' => (int) ($stages[$cid]->items ?? 0),
            'trial' => (int) ($stages[$cid]->trial ?? 0),
            'repeat30' => (int) ($stages[$cid]->repeat30 ?? 0),
            'stable90' => (int) ($stages[$cid]->stable90 ?? 0),
            'verified' => (float) ($revenue[$cid]->verified ?? 0),
            'unreconciled' => (float) ($revenue[$cid]->unreconciled ?? 0),
        ])->sortByDesc('verified')->values()->all();
    }

    private function buyerGroups(): array
    {
        $revenue = $this->milestones()
            ->groupBy('d.buyer_profile_id')
            ->selectRaw('d.buyer_profile_id as bid, '.RevenueQuery::verifiedSum().' as verified, '.RevenueQuery::unreconciledSum().' as unreconciled')
            ->get()
            ->keyBy('bid');

        $items = $this->cohort()
            ->groupBy('d.buyer_profile_id')
            ->selectRaw('d.buyer_profile_id as bid, COUNT(*) as items')
            ->selectRaw($this->reachedSql(DealStage::TRIAL_ORDER).' as trial')
            ->get()
            ->keyBy('bid');

        $ids = $revenue->keys()->merge($items->keys())->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $buyers = DB::table('buyer_profiles as b')
            ->leftJoin('provinces as p', 'p.province_code', '=', 'b.province_code')
            ->whereIn('b.id', $ids)
            ->get(['b.id', 'b.organization_name', 'b.buyer_type', 'b.outlet_count', 'b.allow_public_reference', 'p.name as province_name'])
            ->map(function ($b) use ($revenue, $items) {
                $b->verified = (float) ($revenue[$b->id]->verified ?? 0);
                $b->unreconciled = (float) ($revenue[$b->id]->unreconciled ?? 0);
                $b->items = (int) ($items[$b->id]->items ?? 0);
                $b->trial = (int) ($items[$b->id]->trial ?? 0);

                return $b;
            });

        return BuyerAnonymizer::group($buyers, ['verified', 'unreconciled', 'items', 'trial']);
    }

    private function reachedSql(DealStage $min): string
    {
        $values = array_map(fn (DealStage $s) => "'".$s->value."'", array_filter(DealStage::pipeline(), fn (DealStage $s) => $s->rank() >= $min->rank()));

        return 'SUM(CASE WHEN di.peak_stage IN ('.implode(',', $values).') THEN 1 ELSE 0 END)';
    }
}

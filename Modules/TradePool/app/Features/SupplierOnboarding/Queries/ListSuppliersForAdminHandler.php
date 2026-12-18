<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Models\SupplyHeadroom;
use Modules\TradePool\Models\TradeSupplierProfile;

class ListSuppliersForAdminHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['subject_name', 'eligibility', 'listed_count', 'last_headroom_at', 'updated_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'updated_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return TradeSupplierProfile::query()
            ->select('trade_supplier_profiles.*')
            ->addSelect(['subject_name' => OcopSubject::query()->select('name')->whereColumn('ocop_subjects.id', 'trade_supplier_profiles.ocop_subject_id')])
            ->with('ocopSubject:id,uuid,name,province_name,ocop_star,is_food_business')
            ->withCount(['productProfiles as listed_count' => fn ($q) => $q->where('is_listed', true)])
            ->addSelect(['last_headroom_at' => SupplyHeadroom::query()
                ->selectRaw('MAX(created_at)')
                ->whereColumn('supply_headrooms.ocop_subject_id', 'trade_supplier_profiles.ocop_subject_id')])
            ->when($query->search, fn ($q) => $q->whereHas('ocopSubject', fn ($s) => $s->where('name', 'like', "%{$query->search}%")))
            ->when($query->eligibility, fn ($q) => $q->where('eligibility', $query->eligibility))
            ->when($query->provinceCode, fn ($q) => $q->whereHas('ocopSubject', fn ($s) => $s->where('province_code', $query->provinceCode)))
            ->orderBy($sortField, $sortDir)
            ->orderByDesc('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

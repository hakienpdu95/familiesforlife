<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Support\Collection;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Models\TradeSupplierProfile;

class SearchEnrollableSubjectsHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        if (blank($query->search) && blank($query->provinceCode)) {
            return collect();
        }

        return OcopSubject::query()
            ->select(['id', 'uuid', 'name', 'province_name', 'ward_name', 'ocop_star', 'organization_type'])
            ->withCount('products')
            ->where('is_active', true)
            ->whereNotIn('id', TradeSupplierProfile::withTrashed()->select('ocop_subject_id'))
            ->when($query->search, fn ($q) => $q->where('name', 'like', "%{$query->search}%"))
            ->when($query->provinceCode, fn ($q) => $q->where('province_code', $query->provinceCode))
            ->orderByDesc('ocop_star')
            ->orderBy('name')
            ->limit($query->limit)
            ->get();
    }
}

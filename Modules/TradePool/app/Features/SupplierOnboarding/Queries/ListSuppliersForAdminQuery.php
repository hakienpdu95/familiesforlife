<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryInterface;

class ListSuppliersForAdminQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $eligibility = null,
        public readonly ?string $provinceCode = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'updated_at',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 20,
    ) {}
}

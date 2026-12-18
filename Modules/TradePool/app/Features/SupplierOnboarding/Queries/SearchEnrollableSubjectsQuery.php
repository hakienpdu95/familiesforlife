<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryInterface;

class SearchEnrollableSubjectsQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $provinceCode = null,
        public readonly int $limit = 30,
    ) {}
}

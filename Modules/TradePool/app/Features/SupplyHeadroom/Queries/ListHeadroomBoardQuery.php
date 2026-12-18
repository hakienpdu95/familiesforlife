<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Queries;

use App\Shared\Contracts\QueryInterface;

class ListHeadroomBoardQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $state = null,
        public readonly ?string $provinceCode = null,
        public readonly ?int $categoryId = null,
        public readonly bool $listedOnly = true,
        public readonly int $page = 1,
        public readonly string $sortField = 'ocop_subject_id',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 30,
    ) {}
}

<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryInterface;

class ListDealsForAdminQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $status = null,
        public readonly ?int $ownerId = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'updated_at',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 20,
    ) {}
}

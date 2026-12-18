<?php

namespace Modules\TradePool\Features\Quotes\Queries;

use App\Shared\Contracts\QueryInterface;

class ListQuotesForAdminQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'created_at',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 20,
    ) {}
}

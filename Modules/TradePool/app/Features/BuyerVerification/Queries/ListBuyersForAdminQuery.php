<?php

namespace Modules\TradePool\Features\BuyerVerification\Queries;

use App\Shared\Contracts\QueryInterface;

class ListBuyersForAdminQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $status = null,
        public readonly ?string $buyerType = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'created_at',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 20,
    ) {}
}

<?php

namespace Modules\TradePool\Features\Alerts\Queries;

use App\Shared\Contracts\QueryInterface;

class ListAlertsQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $type = null,
        public readonly ?string $severity = null,
        public readonly ?string $state = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'last_detected_at',
        public readonly string $sortDir = 'desc',
        public readonly int $perPage = 20,
    ) {}
}

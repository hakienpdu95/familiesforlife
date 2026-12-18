<?php

namespace Modules\TradePool\Features\Followups\Queries;

use App\Shared\Contracts\QueryInterface;

class ListFollowupQueueQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $status = null,
        public readonly ?string $checkpoint = null,
        public readonly int $page = 1,
        public readonly string $sortField = 'due_on',
        public readonly string $sortDir = 'asc',
        public readonly int $perPage = 20,
    ) {}
}

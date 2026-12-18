<?php

namespace Modules\TradePool\Features\Quotes\Queries;

use App\Shared\Contracts\QueryInterface;

class ListQuotableProductsQuery implements QueryInterface
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?int $categoryId = null,
    ) {}
}

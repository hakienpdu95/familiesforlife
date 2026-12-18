<?php

namespace Modules\TradePool\Features\SupplierSelfService\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\TradeAccessLink;

class GetSupplierLinkFormQuery implements QueryInterface
{
    public function __construct(public readonly TradeAccessLink $link) {}
}

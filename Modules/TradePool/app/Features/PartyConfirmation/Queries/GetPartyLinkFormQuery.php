<?php

namespace Modules\TradePool\Features\PartyConfirmation\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\TradeAccessLink;

class GetPartyLinkFormQuery implements QueryInterface
{
    public function __construct(public readonly TradeAccessLink $link) {}
}

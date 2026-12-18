<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\TradeSupplierProfile;

class GetSupplierOverviewQuery implements QueryInterface
{
    public function __construct(public readonly TradeSupplierProfile $profile) {}
}

<?php

namespace Modules\TradePool\Features\Deals\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;

class ListDealableProductsHandler implements QueryHandlerInterface
{
    /** @return array<int, string> ocop_product_id => label */
    public function handle(QueryInterface $query): array
    {
        return TradeProductProfile::query()
            ->whereIn('ocop_subject_id', TradeSupplierProfile::where('eligibility', SupplierEligibility::ELIGIBLE)->select('ocop_subject_id'))
            ->whereNotIn('ocop_product_id', $query->excludeProductIds)
            ->with(['ocopProduct:id,name', 'ocopSubject:id,name,province_name'])
            ->get()
            ->filter(fn (TradeProductProfile $p) => $p->ocopProduct !== null)
            ->sortBy(fn (TradeProductProfile $p) => $p->ocopProduct->name)
            ->mapWithKeys(fn (TradeProductProfile $p) => [
                $p->ocop_product_id => trim($p->ocopProduct->name.' — '.$p->ocopSubject?->name.($p->ocopSubject?->province_name ? ' ('.$p->ocopSubject->province_name.')' : '').($p->is_listed ? '' : ' · '.__('chưa niêm yết'))),
            ])
            ->all();
    }
}

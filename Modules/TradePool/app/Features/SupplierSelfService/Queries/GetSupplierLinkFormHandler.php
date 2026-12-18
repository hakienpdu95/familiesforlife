<?php

namespace Modules\TradePool\Features\SupplierSelfService\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Support\HeadroomStateResolver;

class GetSupplierLinkFormHandler implements QueryHandlerInterface
{
    /** @return array<string, mixed> */
    public function handle(QueryInterface $query): array
    {
        $link = $query->link->load('ocopSubject:id,name');

        $products = TradeProductProfile::query()
            ->where('ocop_subject_id', $link->ocop_subject_id)
            ->where('is_listed', true)
            ->with(['ocopProduct:id,name', 'latestHeadroom'])
            ->orderBy('id')
            ->get()
            ->each(fn (TradeProductProfile $p) => $p->setAttribute('headroom_state', HeadroomStateResolver::resolve($p->latestHeadroom)));

        return [
            'link' => $link,
            'subjectName' => $link->ocopSubject?->name,
            'products' => $products,
        ];
    }
}

<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Features\SupplierOnboarding\Actions\CheckSupplierEligibilityAction;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeRecognition;
use Modules\TradePool\Support\HeadroomStateResolver;

class GetSupplierOverviewHandler implements QueryHandlerInterface
{
    public function __construct(private readonly CheckSupplierEligibilityAction $check) {}

    /** @return array<string, mixed> */
    public function handle(QueryInterface $query): array
    {
        $profile = $query->profile->load(['ocopSubject', 'approvedBy:id,name']);
        $subjectId = $profile->ocop_subject_id;

        $profiles = TradeProductProfile::query()
            ->where('ocop_subject_id', $subjectId)
            ->with(['latestHeadroom', 'currentPriceTiers'])
            ->get()
            ->keyBy('ocop_product_id');

        $products = OcopProduct::query()
            ->where('ocop_subject_id', $subjectId)
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'star_rating', 'status', 'shelf_life_value', 'shelf_life_unit'])
            ->map(function (OcopProduct $product) use ($profiles) {
                $tradeProfile = $profiles->get($product->id);

                return (object) [
                    'product' => $product,
                    'profile' => $tradeProfile,
                    'state' => HeadroomStateResolver::resolve($tradeProfile?->latestHeadroom),
                ];
            });

        return [
            'profile' => $profile,
            'checks' => $this->check->handle($profile),
            'products' => $products,
            'recognitions' => TradeRecognition::query()
                ->where('ocop_subject_id', $subjectId)
                ->with(['media', 'ocopProduct:id,name'])
                ->orderByDesc('decision_date')
                ->get(),
            'links' => TradeAccessLink::query()
                ->where('ocop_subject_id', $subjectId)
                ->with('createdBy:id,name')
                ->latest('id')
                ->limit(10)
                ->get(),
        ];
    }
}

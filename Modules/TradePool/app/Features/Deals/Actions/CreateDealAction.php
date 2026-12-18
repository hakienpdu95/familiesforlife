<?php

namespace Modules\TradePool\Features\Deals\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\DealStatus;
use Modules\TradePool\Features\Deals\Data\DealData;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\TradeQuote;
use Modules\TradePool\Support\DocumentCode;

class CreateDealAction
{
    use AsAction;

    public function __construct(private readonly AddDealItemAction $addItem) {}

    /** @param array<int, int> $productIds */
    public function handle(BuyerProfile $buyer, DealData $data, ?TradeQuote $quote = null, array $productIds = []): Deal
    {
        if (! $buyer->isVerified()) {
            throw ValidationException::withMessages(['buyer_profile_id' => __('Chỉ mở thương vụ với bên mua đã xác minh.')]);
        }

        if ($quote !== null && $quote->buyer_profile_id !== $buyer->id) {
            throw ValidationException::withMessages(['trade_quote_id' => __('Báo giá không thuộc bên mua này.')]);
        }

        return DB::transaction(function () use ($buyer, $data, $quote, $productIds) {
            $deal = Deal::create([
                ...$data->toArray(),
                'code' => DocumentCode::next('deals', 'TP'),
                'buyer_profile_id' => $buyer->id,
                'trade_quote_id' => $quote?->id,
                'buyer_rfq_id' => $quote?->buyer_rfq_id,
                'trade_pool_id' => $quote?->trade_pool_id,
                'owner_id' => $data->owner_id ?? auth()->id(),
                'status' => DealStatus::PROPOSED,
                'created_by' => auth()->id(),
            ]);

            $prices = collect($quote?->items ?? [])->keyBy('ocop_product_id');
            $ids = collect($productIds)->merge($prices->keys())->map(fn ($id) => (int) $id)->unique()->values();

            OcopProduct::query()->whereIn('id', $ids)->get()->each(
                fn (OcopProduct $product) => $this->addItem->handle($deal, $product, $prices->get($product->id)['unit_price'] ?? null)
            );

            return $deal;
        });
    }
}

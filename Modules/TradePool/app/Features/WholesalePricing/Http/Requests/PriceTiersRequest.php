<?php

namespace Modules\TradePool\Features\WholesalePricing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\PriceBasis;

class PriceTiersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price_basis' => ['required', Rule::enum(PriceBasis::class)],
            'effective_from' => ['nullable', 'date', 'after_or_equal:today'],
            'tiers' => ['required', 'array', 'min:1', 'max:10'],
            'tiers.*.min_qty' => ['required', 'numeric', 'min:0'],
            'tiers.*.max_qty' => ['nullable', 'numeric', 'min:0'],
            'tiers.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'price_basis' => __('Cơ sở giá'),
            'effective_from' => __('Hiệu lực từ'),
            'tiers.*.min_qty' => __('Số lượng từ'),
            'tiers.*.max_qty' => __('Số lượng đến'),
            'tiers.*.unit_price' => __('Đơn giá'),
        ];
    }
}

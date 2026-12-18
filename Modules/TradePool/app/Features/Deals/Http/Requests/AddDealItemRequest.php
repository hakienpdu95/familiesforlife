<?php

namespace Modules\TradePool\Features\Deals\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\DropReason;

class AddDealItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $replacing = $this->routeIs('backend.trade-pool.deal-items.replace');

        return [
            'ocop_product_id' => ['required', 'integer', 'exists:ocop_products,id'],
            'agreed_unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'success_fee_rate' => [$replacing ? 'prohibited' : 'nullable', 'numeric', 'min:0', 'max:100'],
            'dropped_reason' => [$replacing ? 'required' : 'prohibited', Rule::enum(DropReason::class)],
            'dropped_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'ocop_product_id' => __('Sản phẩm'),
            'agreed_unit_price' => __('Đơn giá chốt'),
            'success_fee_rate' => __('Tỷ lệ phí thành công'),
            'dropped_reason' => __('Lý do'),
        ];
    }
}

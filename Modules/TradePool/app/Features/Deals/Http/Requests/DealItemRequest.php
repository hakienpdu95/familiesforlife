<?php

namespace Modules\TradePool\Features\Deals\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DealItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agreed_unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'success_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shipping_batch_code' => ['nullable', 'string', 'max:40'],
            'delivery_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'agreed_unit_price' => __('Đơn giá chốt'),
            'success_fee_rate' => __('Tỷ lệ phí thành công'),
            'shipping_batch_code' => __('Mã chuyến gom'),
            'delivery_note' => __('Ghi chú giao nhận'),
        ];
    }
}

<?php

namespace Modules\TradePool\Features\BuyerVerification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\BuyerType;

class BuyerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255'],
            'buyer_type' => ['required', Rule::enum(BuyerType::class)],
            'outlet_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'contact_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'province_code' => ['required', 'string', 'size:2', 'exists:provinces,province_code'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'organization_name' => __('Tên đơn vị'),
            'buyer_type' => __('Loại bên mua'),
            'outlet_count' => __('Số điểm bán'),
            'contact_name' => __('Người liên hệ'),
            'phone' => __('Số điện thoại'),
            'province_code' => __('Tỉnh/thành'),
            'address' => __('Địa chỉ'),
        ];
    }
}

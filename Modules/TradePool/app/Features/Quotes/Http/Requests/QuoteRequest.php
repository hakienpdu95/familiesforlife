<?php

namespace Modules\TradePool\Features\Quotes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buyer_profile_id' => ['required', 'integer', 'exists:buyer_profiles,id'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'terms' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'buyer_profile_id' => __('Bên mua'),
            'quantities' => __('Sản phẩm'),
            'valid_days' => __('Hiệu lực (ngày)'),
            'terms' => __('Điều khoản'),
        ];
    }
}

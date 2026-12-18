<?php

namespace Modules\TradePool\Features\Milestones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\ConfirmationDecision;

class ConfirmationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(ConfirmationDecision::class)],
            'confirmed_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'confirmed_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'quality_rating' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000', 'required_if:decision,disputed'],
        ];
    }

    public function messages(): array
    {
        return ['comment.required_if' => __('Ghi rõ điểm sai lệch.')];
    }

    public function attributes(): array
    {
        return [
            'decision' => __('Kết quả'),
            'confirmed_qty' => __('Số lượng thực nhận'),
            'confirmed_amount' => __('Số tiền'),
            'quality_rating' => __('Đánh giá chất lượng'),
            'comment' => __('Ghi chú'),
        ];
    }
}

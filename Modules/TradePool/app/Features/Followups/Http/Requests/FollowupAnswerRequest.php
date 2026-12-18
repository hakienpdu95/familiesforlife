<?php

namespace Modules\TradePool\Features\Followups\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\FollowupBlocker;

class FollowupAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reordered' => ['required', 'boolean'],
            'blocker' => ['nullable', 'required_if:reordered,0', Rule::enum(FollowupBlocker::class)],
            'blocker_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['blocker.required_if' => __('Chọn lý do chưa tái đặt.')];
    }

    public function attributes(): array
    {
        return [
            'reordered' => __('Đã tái đặt'),
            'blocker' => __('Lý do chưa tái đặt'),
            'blocker_note' => __('Ghi chú'),
        ];
    }
}

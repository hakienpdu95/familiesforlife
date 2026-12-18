<?php

namespace Modules\TradePool\Features\Deals\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\DropReason;

class DropDealItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dropped_reason' => ['required', Rule::enum(DropReason::class)],
            'dropped_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['dropped_reason' => __('Lý do'), 'dropped_note' => __('Ghi chú')];
    }
}

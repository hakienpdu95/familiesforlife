<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplierProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'can_issue_einvoice' => ['boolean'],
            'food_safety_cert_no' => ['nullable', 'string', 'max:100'],
            'food_safety_cert_expiry' => ['nullable', 'date'],
            'reminder_cycle_days' => ['required', 'integer', 'min:7', 'max:180'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['can_issue_einvoice' => $this->boolean('can_issue_einvoice')]);
    }

    public function attributes(): array
    {
        return [
            'contact_name' => __('Người liên hệ'),
            'contact_phone' => __('Số điện thoại liên hệ'),
            'contact_email' => __('Email liên hệ'),
            'food_safety_cert_no' => __('Số giấy chứng nhận ATTP'),
            'food_safety_cert_expiry' => __('Hạn giấy chứng nhận ATTP'),
            'reminder_cycle_days' => __('Chu kỳ nhắc cập nhật'),
        ];
    }
}

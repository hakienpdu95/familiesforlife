<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\StorageClass;

class ProductProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_listed' => ['boolean'],
            'unit' => ['required', 'string', 'max:20'],
            'pack_spec' => ['nullable', 'string', 'max:150', 'required_if:is_listed,true'],
            'moq' => ['nullable', 'numeric', 'min:0'],
            'monthly_capacity' => ['nullable', 'numeric', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'season_months' => ['nullable', 'array'],
            'season_months.*' => ['integer', 'between:1,12'],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'storage_class' => ['required', Rule::enum(StorageClass::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_listed' => $this->boolean('is_listed'),
            'season_months' => $this->input('season_months', []),
        ]);
    }

    public function attributes(): array
    {
        return [
            'unit' => __('Đơn vị bán sỉ'),
            'pack_spec' => __('Quy cách đóng gói'),
            'moq' => __('Đơn tối thiểu'),
            'monthly_capacity' => __('Công suất tối đa/tháng'),
            'shelf_life_days' => __('Hạn sử dụng (ngày)'),
            'lead_time_days' => __('Thời gian chuẩn bị hàng'),
            'storage_class' => __('Điều kiện bảo quản'),
        ];
    }
}

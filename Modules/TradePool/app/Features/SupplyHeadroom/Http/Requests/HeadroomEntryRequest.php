<?php

namespace Modules\TradePool\Features\SupplyHeadroom\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Enums\HeadroomDataQuality;

class HeadroomEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'availability' => ['required', Rule::enum(HeadroomAvailability::class)],
            'available_qty' => ['nullable', 'numeric', 'min:0'],
            'committed_qty' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'data_quality' => ['required', Rule::enum(HeadroomDataQuality::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'availability' => __('Tình trạng hàng'),
            'available_qty' => __('Số lượng khả dụng'),
            'committed_qty' => __('Đã cam kết kênh khác'),
            'valid_until' => __('Đủ hàng đến ngày'),
            'data_quality' => __('Độ tin cậy dữ liệu'),
        ];
    }
}

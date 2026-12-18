<?php

namespace Modules\TradePool\Features\Reports\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\BuyerType;
use Modules\TradePool\Features\Reports\Data\ReportFilters;

class TradeReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'province_code' => ['nullable', 'string', 'exists:provinces,province_code'],
            'campaign_activity_id' => ['nullable', 'integer', 'exists:campaign_activities,id'],
            'buyer_type' => ['nullable', Rule::enum(BuyerType::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'to.after_or_equal' => __('Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.'),
            'from.date_format' => __('Ngày không hợp lệ.'),
            'to.date_format' => __('Ngày không hợp lệ.'),
        ];
    }

    public function filters(): ReportFilters
    {
        $filters = ReportFilters::fromArray(array_filter($this->validated(), fn ($v) => $v !== null && $v !== ''));

        if ($filters->from->diffInDays($filters->to) > 366 * 3) {
            return new ReportFilters($filters->to->copy()->subYears(3)->startOfDay(), $filters->to, $filters->provinceCode, $filters->campaignActivityId, $filters->buyerType);
        }

        return $filters;
    }
}

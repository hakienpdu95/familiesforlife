<?php

namespace Modules\TradePool\Features\Milestones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\PaymentStatus;

class MilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->route('milestone') === null;

        return [
            'type' => [$creating ? 'required' : 'prohibited', Rule::enum(MilestoneType::class)],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'ordered_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'delivered_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'rejected_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'delivery_status' => ['nullable', Rule::enum(DeliveryStatus::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'array', 'max:10'],
            'evidence.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /** @return array<string, mixed> */
    public function milestoneAttributes(): array
    {
        return [
            'type' => $this->input('type', $this->route('milestone')?->type?->value),
            ...$this->safe()->except(['type', 'evidence', 'photos']),
        ];
    }

    public function messages(): array
    {
        return ['occurred_on.before_or_equal' => __('Ngày diễn ra không được sau hôm nay.')];
    }

    public function attributes(): array
    {
        return [
            'type' => __('Loại mốc'),
            'occurred_on' => __('Ngày diễn ra'),
            'ordered_qty' => __('Số lượng đặt'),
            'delivered_qty' => __('Số lượng đã giao'),
            'rejected_qty' => __('Số lượng trả lại'),
            'amount' => __('Giá trị đơn'),
            'paid_amount' => __('Đã thanh toán'),
            'evidence' => __('Chứng từ'),
            'photos' => __('Ảnh lô hàng'),
        ];
    }
}

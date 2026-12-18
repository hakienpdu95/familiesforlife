<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\RecognitionKind;
use Modules\TradePool\Enums\RecognitionLevel;
use Modules\TradePool\Models\TradeRecognition;

class RecognitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(RecognitionKind::class)],
            'level' => ['required', Rule::enum(RecognitionLevel::class)],
            'decision_no' => ['required', 'string', 'max:100'],
            'decision_date' => ['required', 'date', 'before_or_equal:today'],
            'issuer' => ['required', 'string', 'max:255'],
            'recognition_year' => ['required', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
            'ocop_product_id' => ['nullable', 'integer', 'exists:ocop_products,id'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:decision_date'],
            'note' => ['nullable', 'string', 'max:500'],
            'certificates' => ['required', 'array', 'min:1', 'max:'.TradeRecognition::MAX_CERTIFICATES],
            'certificates.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kind' => __('Loại công nhận'),
            'level' => __('Cấp công nhận'),
            'decision_no' => __('Số quyết định'),
            'decision_date' => __('Ngày quyết định'),
            'issuer' => __('Cơ quan ban hành'),
            'recognition_year' => __('Năm bình chọn'),
            'valid_until' => __('Hiệu lực đến'),
            'certificates' => __('File chứng nhận'),
        ];
    }
}

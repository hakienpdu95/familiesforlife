<?php

namespace Modules\TradePool\Features\Deals\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->route('deal') === null;

        return [
            'buyer_profile_id' => [$creating ? 'required' : 'prohibited', 'integer', 'exists:buyer_profiles,id'],
            'trade_quote_id' => [$creating ? 'nullable' : 'prohibited', 'integer', 'exists:trade_quotes,id'],
            'product_ids' => [$creating ? 'nullable' : 'prohibited', 'array', 'max:50'],
            'product_ids.*' => ['integer', 'exists:ocop_products,id'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'campaign_activity_id' => ['nullable', 'integer', 'exists:campaign_activities,id'],
            'success_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mou_signed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, mixed> */
    public function dealAttributes(): array
    {
        return $this->safe()->only(['owner_id', 'campaign_activity_id', 'success_fee_rate', 'mou_signed_on', 'note']);
    }

    public function messages(): array
    {
        return ['mou_signed_on.before_or_equal' => __('Ngày ký MOU không được sau hôm nay.')];
    }

    public function attributes(): array
    {
        return [
            'buyer_profile_id' => __('Bên mua'),
            'trade_quote_id' => __('Báo giá'),
            'product_ids' => __('Sản phẩm'),
            'owner_id' => __('Người phụ trách'),
            'campaign_activity_id' => __('Sự kiện xúc tiến'),
            'success_fee_rate' => __('Tỷ lệ phí thành công'),
            'mou_signed_on' => __('Ngày ký MOU'),
        ];
    }
}

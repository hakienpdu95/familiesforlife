<?php

namespace Modules\TradePool\Features\Milestones\Support;

use Illuminate\Validation\ValidationException;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\PaymentStatus;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Models\DealItem;

class MilestoneAttributes
{
    /** @return array<string, mixed> */
    public static function from(DealItem $item, MilestoneType $type, MilestoneData $data): array
    {
        $base = ['occurred_on' => $data->occurred_on, 'note' => $data->note];

        if ($type !== MilestoneType::ORDER) {
            return [...$base, 'ordered_qty' => null, 'delivered_qty' => null, 'rejected_qty' => null, 'amount' => null,
                'delivery_status' => null, 'payment_status' => null, 'paid_amount' => null];
        }

        if ($data->ordered_qty === null || $data->ordered_qty <= 0) {
            throw ValidationException::withMessages(['ordered_qty' => __('Đơn hàng cần số lượng đặt.')]);
        }

        if ($data->delivered_qty !== null && $data->rejected_qty !== null && $data->rejected_qty > $data->delivered_qty) {
            throw ValidationException::withMessages(['rejected_qty' => __('Số lượng trả lại không vượt quá số đã giao.')]);
        }

        $amount = $data->amount ?? ($item->agreed_unit_price !== null ? round($data->ordered_qty * (float) $item->agreed_unit_price, 2) : null);

        if ($data->paid_amount !== null && $amount !== null && $data->paid_amount > $amount) {
            throw ValidationException::withMessages(['paid_amount' => __('Số tiền đã thanh toán không vượt quá giá trị đơn.')]);
        }

        return [
            ...$base,
            'ordered_qty' => $data->ordered_qty,
            'delivered_qty' => $data->delivered_qty,
            'rejected_qty' => $data->rejected_qty,
            'amount' => $amount,
            'delivery_status' => DeliveryStatus::tryFrom((string) $data->delivery_status) ?? DeliveryStatus::PENDING,
            'payment_status' => PaymentStatus::tryFrom((string) $data->payment_status) ?? PaymentStatus::UNPAID,
            'paid_amount' => $data->paid_amount,
        ];
    }
}

<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum PaymentStatus: string
{
    use HasOptions;

    case UNPAID = 'unpaid';
    case PARTIALLY_PAID = 'partially_paid';
    case PAID = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => __('Chưa thanh toán'),
            self::PARTIALLY_PAID => __('Thanh toán một phần'),
            self::PAID => __('Đã thanh toán'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::UNPAID => 'badge-ghost',
            self::PARTIALLY_PAID => 'badge-warning',
            self::PAID => 'badge-success',
        };
    }

    public function countsAsPaid(): bool
    {
        return $this === self::PAID || $this === self::PARTIALLY_PAID;
    }
}

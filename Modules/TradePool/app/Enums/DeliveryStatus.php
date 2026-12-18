<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum DeliveryStatus: string
{
    use HasOptions;

    case PENDING = 'pending';
    case DELIVERED = 'delivered';
    case PARTIALLY_DELIVERED = 'partially_delivered';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('Chờ giao'),
            self::DELIVERED => __('Đã giao'),
            self::PARTIALLY_DELIVERED => __('Giao một phần'),
            self::FAILED => __('Giao thất bại'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-ghost',
            self::DELIVERED => 'badge-success',
            self::PARTIALLY_DELIVERED => 'badge-warning',
            self::FAILED => 'badge-error',
        };
    }

    public function countsAsDelivered(): bool
    {
        return $this === self::DELIVERED || $this === self::PARTIALLY_DELIVERED;
    }
}

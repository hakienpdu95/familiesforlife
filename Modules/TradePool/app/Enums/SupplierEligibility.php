<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum SupplierEligibility: string
{
    use HasOptions;

    case PENDING = 'pending';
    case ELIGIBLE = 'eligible';
    case SUSPENDED = 'suspended';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('Chờ duyệt'),
            self::ELIGIBLE => __('Đủ điều kiện'),
            self::SUSPENDED => __('Tạm ngưng'),
            self::REJECTED => __('Không đạt'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-warning',
            self::ELIGIBLE => 'badge-success',
            self::SUSPENDED => 'badge-neutral',
            self::REJECTED => 'badge-error',
        };
    }
}

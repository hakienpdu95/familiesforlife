<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum BuyerStatus: string
{
    use HasOptions;

    case PENDING = 'pending';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('Chờ xác minh'),
            self::VERIFIED => __('Đã xác minh'),
            self::REJECTED => __('Từ chối'),
            self::SUSPENDED => __('Tạm khoá'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-warning',
            self::VERIFIED => 'badge-success',
            self::REJECTED => 'badge-error',
            self::SUSPENDED => 'badge-neutral',
        };
    }
}

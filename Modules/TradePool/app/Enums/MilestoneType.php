<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum MilestoneType: string
{
    use HasOptions;

    case SAMPLE_SENT = 'sample_sent';
    case SAMPLE_FEEDBACK = 'sample_feedback';
    case AGREEMENT = 'agreement';
    case ORDER = 'order';

    public function label(): string
    {
        return match ($this) {
            self::SAMPLE_SENT => __('Gửi mẫu'),
            self::SAMPLE_FEEDBACK => __('Phản hồi mẫu'),
            self::AGREEMENT => __('Thỏa thuận đặt thử'),
            self::ORDER => __('Đơn hàng'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SAMPLE_SENT => 'badge-info',
            self::SAMPLE_FEEDBACK => 'badge-info badge-outline',
            self::AGREEMENT => 'badge-primary',
            self::ORDER => 'badge-warning',
        };
    }

    public function needsConfirmation(): bool
    {
        return $this === self::ORDER;
    }
}

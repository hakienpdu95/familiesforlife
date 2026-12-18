<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum FollowupStatus: string
{
    use HasOptions;

    case SCHEDULED = 'scheduled';
    case SENT = 'sent';
    case ANSWERED = 'answered';
    case OVERDUE = 'overdue';
    case SKIPPED = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::SCHEDULED => __('Đã lên lịch'),
            self::SENT => __('Đã gửi'),
            self::ANSWERED => __('Đã trả lời'),
            self::OVERDUE => __('Quá hạn'),
            self::SKIPPED => __('Bỏ qua'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SCHEDULED => 'badge-ghost',
            self::SENT => 'badge-info',
            self::ANSWERED => 'badge-success',
            self::OVERDUE => 'badge-error',
            self::SKIPPED => 'badge-neutral',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::SCHEDULED || $this === self::SENT || $this === self::OVERDUE;
    }
}

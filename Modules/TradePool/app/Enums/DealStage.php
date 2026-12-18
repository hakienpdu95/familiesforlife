<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum DealStage: string
{
    use HasOptions;

    case PROPOSED = 'proposed';
    case SAMPLE_SENT = 'sample_sent';
    case AGREED = 'agreed';
    case TRIAL_ORDER = 'trial_order';
    case REPEAT_30 = 'repeat_30';
    case STABLE_90 = 'stable_90';
    case DROPPED = 'dropped';
    case REPLACED = 'replaced';

    public function label(): string
    {
        return match ($this) {
            self::PROPOSED => __('Đề xuất'),
            self::SAMPLE_SENT => __('Đã gửi mẫu'),
            self::AGREED => __('Đã thỏa thuận'),
            self::TRIAL_ORDER => __('Đơn thử'),
            self::REPEAT_30 => __('Tái đặt 30 ngày'),
            self::STABLE_90 => __('Ổn định 90 ngày'),
            self::DROPPED => __('Đã dừng'),
            self::REPLACED => __('Đã thay thế'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PROPOSED => 'badge-ghost',
            self::SAMPLE_SENT => 'badge-info',
            self::AGREED => 'badge-primary',
            self::TRIAL_ORDER => 'badge-warning',
            self::REPEAT_30 => 'badge-success',
            self::STABLE_90 => 'badge-success badge-outline',
            self::DROPPED => 'badge-neutral',
            self::REPLACED => 'badge-neutral badge-outline',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::PROPOSED => 0,
            self::SAMPLE_SENT => 1,
            self::AGREED => 2,
            self::TRIAL_ORDER => 3,
            self::REPEAT_30 => 4,
            self::STABLE_90 => 5,
            self::DROPPED, self::REPLACED => -1,
        };
    }

    public function isClosed(): bool
    {
        return $this === self::DROPPED || $this === self::REPLACED;
    }

    /** @return array<int, self> */
    public static function pipeline(): array
    {
        return [self::PROPOSED, self::SAMPLE_SENT, self::AGREED, self::TRIAL_ORDER, self::REPEAT_30, self::STABLE_90];
    }
}

<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum DealStatus: string
{
    use HasOptions;

    case PROPOSED = 'proposed';
    case SAMPLE_SENT = 'sample_sent';
    case AGREED = 'agreed';
    case TRIAL_ORDER = 'trial_order';
    case REPEAT_30 = 'repeat_30';
    case STABLE_90 = 'stable_90';
    case LOST = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::PROPOSED => __('Đề xuất'),
            self::SAMPLE_SENT => __('Đã gửi mẫu'),
            self::AGREED => __('Đã thỏa thuận'),
            self::TRIAL_ORDER => __('Đơn thử'),
            self::REPEAT_30 => __('Tái đặt 30 ngày'),
            self::STABLE_90 => __('Ổn định 90 ngày'),
            self::LOST => __('Không thành'),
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
            self::LOST => 'badge-neutral',
        };
    }

    public static function fromStage(DealStage $stage): self
    {
        return self::from($stage->value);
    }
}

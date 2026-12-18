<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum AccessLinkPurpose: string
{
    use HasOptions;

    case HEADROOM_UPDATE = 'headroom_update';
    case MILESTONE_CONFIRM = 'milestone_confirm';
    case FOLLOWUP_CHECK = 'followup_check';

    public function label(): string
    {
        return match ($this) {
            self::HEADROOM_UPDATE => __('Cập nhật dư địa'),
            self::MILESTONE_CONFIRM => __('Xác nhận mốc'),
            self::FOLLOWUP_CHECK => __('Hỏi tái đặt 30/90'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::HEADROOM_UPDATE => 'badge-info',
            self::MILESTONE_CONFIRM => 'badge-primary',
            self::FOLLOWUP_CHECK => 'badge-secondary',
        };
    }
}

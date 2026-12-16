<?php

namespace Modules\ProvinceShowcase\Enums;

enum CampaignActivityStatus: string
{
    case Planned = 'planned';
    case Confirmed = 'confirmed';
    case Done = 'done';
    case Postponed = 'postponed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => __('Kế hoạch'),
            self::Confirmed => __('Đã xác nhận'),
            self::Done => __('Đã diễn ra'),
            self::Postponed => __('Tạm hoãn'),
            self::Cancelled => __('Đã huỷ'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Planned => 'badge-ghost',
            self::Confirmed => 'badge-info badge-soft',
            self::Done => 'badge-success badge-soft',
            self::Postponed => 'badge-warning badge-soft',
            self::Cancelled => 'badge-error badge-soft',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'text' => $s->label(), 'badge' => $s->badgeClass()], self::cases());
    }
}

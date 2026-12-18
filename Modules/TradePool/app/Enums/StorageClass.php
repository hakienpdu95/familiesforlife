<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum StorageClass: string
{
    use HasOptions;

    case AMBIENT = 'ambient';
    case COOL = 'cool';
    case FROZEN = 'frozen';

    public function label(): string
    {
        return match ($this) {
            self::AMBIENT => __('Nhiệt độ thường'),
            self::COOL => __('Bảo quản mát'),
            self::FROZEN => __('Đông lạnh'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AMBIENT => 'badge-ghost',
            self::COOL => 'badge-info',
            self::FROZEN => 'badge-primary',
        };
    }
}

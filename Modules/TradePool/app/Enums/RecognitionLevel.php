<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum RecognitionLevel: string
{
    use HasOptions;

    case DISTRICT = 'district';
    case PROVINCE = 'province';
    case REGION = 'region';
    case NATIONAL = 'national';

    public function label(): string
    {
        return match ($this) {
            self::DISTRICT => __('Cấp huyện'),
            self::PROVINCE => __('Cấp tỉnh'),
            self::REGION => __('Cấp khu vực'),
            self::NATIONAL => __('Cấp quốc gia'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DISTRICT => 'badge-ghost',
            self::PROVINCE => 'badge-info',
            self::REGION => 'badge-primary',
            self::NATIONAL => 'badge-success',
        };
    }
}

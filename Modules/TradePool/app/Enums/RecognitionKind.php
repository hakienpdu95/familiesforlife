<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum RecognitionKind: string
{
    use HasOptions;

    case CNNT_TYPICAL = 'cnnt_typical';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CNNT_TYPICAL => __('Sản phẩm CNNT tiêu biểu'),
            self::OTHER => __('Công nhận khác'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CNNT_TYPICAL => 'badge-primary',
            self::OTHER => 'badge-ghost',
        };
    }
}

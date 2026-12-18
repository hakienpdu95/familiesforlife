<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum AlertSeverity: string
{
    use HasOptions;

    case WARNING = 'warning';
    case ERROR = 'error';

    public function label(): string
    {
        return match ($this) {
            self::WARNING => __('Cần chú ý'),
            self::ERROR => __('Nghiêm trọng'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::WARNING => 'badge-warning',
            self::ERROR => 'badge-error',
        };
    }
}

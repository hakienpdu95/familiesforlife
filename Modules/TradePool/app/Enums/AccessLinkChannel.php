<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum AccessLinkChannel: string
{
    use HasOptions;

    case EMAIL = 'email';
    case MANUAL_COPY = 'manual_copy';

    public function label(): string
    {
        return match ($this) {
            self::EMAIL => __('Email'),
            self::MANUAL_COPY => __('Sao chép thủ công'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::EMAIL => 'badge-ghost',
            self::MANUAL_COPY => 'badge-ghost',
        };
    }
}

<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum HeadroomSource: string
{
    use HasOptions;

    case ADMIN = 'admin';
    case SUPPLIER_LINK = 'supplier_link';
    case IMPORT = 'import';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => __('Admin nhập'),
            self::SUPPLIER_LINK => __('Cơ sở tự cập nhật'),
            self::IMPORT => __('Nhập file'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ADMIN => 'badge-ghost',
            self::SUPPLIER_LINK => 'badge-info',
            self::IMPORT => 'badge-ghost',
        };
    }
}

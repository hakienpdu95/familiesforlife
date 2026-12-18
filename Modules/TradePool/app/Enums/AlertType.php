<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum AlertType: string
{
    use HasOptions;

    case SUPPLY_RISK = 'supply_risk';
    case CERT_EXPIRY = 'cert_expiry';
    case FOLLOWUP_OVERDUE = 'followup_overdue';
    case MILESTONE_DISPUTED = 'milestone_disputed';

    public function label(): string
    {
        return match ($this) {
            self::SUPPLY_RISK => __('Sắp hụt nguồn'),
            self::CERT_EXPIRY => __('Chứng nhận sắp hết hạn'),
            self::FOLLOWUP_OVERDUE => __('Theo dõi 30/90 quá hạn'),
            self::MILESTONE_DISPUTED => __('Mốc có sai lệch'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SUPPLY_RISK => 'badge-warning',
            self::CERT_EXPIRY => 'badge-info',
            self::FOLLOWUP_OVERDUE => 'badge-secondary',
            self::MILESTONE_DISPUTED => 'badge-error',
        };
    }
}

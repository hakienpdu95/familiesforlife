<?php

namespace Modules\TradePool\Features\Alerts\Data;

use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;

final class AlertCandidate
{
    public function __construct(
        public readonly string $fingerprint,
        public readonly AlertType $type,
        public readonly AlertSeverity $severity,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly array $payload = [],
        public readonly ?int $ocopSubjectId = null,
        public readonly ?int $dealItemId = null,
    ) {}
}

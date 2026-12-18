<?php

namespace Modules\TradePool\Features\Alerts\Detectors;

use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;

interface AlertDetector
{
    public function type(): AlertType;

    /** @return iterable<int, AlertCandidate> */
    public function detect(): iterable;
}

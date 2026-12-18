<?php

namespace Modules\TradePool\Features\Alerts\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\TradeAlert;

class AcknowledgeAlertAction
{
    use AsAction;

    public function handle(TradeAlert $alert): TradeAlert
    {
        if ($alert->acknowledged_at === null && $alert->resolved_at === null) {
            $alert->fill(['acknowledged_at' => now(), 'acknowledged_by' => auth()->id()])->save();
        }

        return $alert;
    }
}

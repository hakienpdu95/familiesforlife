<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\TradeRecognition;

class DeleteRecognitionAction
{
    use AsAction;

    public function handle(TradeRecognition $recognition): void
    {
        $recognition->update(['updated_by' => auth()->id()]);
        $recognition->delete();
    }
}

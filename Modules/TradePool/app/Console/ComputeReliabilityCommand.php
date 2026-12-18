<?php

namespace Modules\TradePool\Console;

use Illuminate\Console\Command;
use Modules\TradePool\Features\Reliability\Actions\ComputeSupplierReliabilityAction;

class ComputeReliabilityCommand extends Command
{
    protected $signature = 'tradepool:reliability';

    protected $description = 'Tính lại điểm uy tín của cơ sở cung ứng (§7.4)';

    public function handle(ComputeSupplierReliabilityAction $action): int
    {
        $this->info(__('Đã cập nhật :count cơ sở.', ['count' => $action->handle()]));

        return self::SUCCESS;
    }
}

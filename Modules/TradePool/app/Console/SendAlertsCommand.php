<?php

namespace Modules\TradePool\Console;

use Illuminate\Console\Command;
use Modules\TradePool\Features\Alerts\Actions\SyncTradeAlertsAction;

class SendAlertsCommand extends Command
{
    protected $signature = 'tradepool:alerts {--dry-run : Chỉ đếm, không ghi và không gửi}';

    protected $description = 'Quét cảnh báo Trade-Pool (hụt nguồn, chứng nhận, 30/90 quá hạn, mốc sai lệch) và gửi bản tin cho admin';

    public function handle(SyncTradeAlertsAction $action): int
    {
        $stats = $action->handle((bool) $this->option('dry-run'));

        $this->table(array_keys($stats), [array_values($stats)]);

        return self::SUCCESS;
    }
}

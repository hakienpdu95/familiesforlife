<?php

namespace Modules\TradePool\Console;

use Illuminate\Console\Command;
use Modules\TradePool\Features\Followups\Actions\DispatchDueFollowupsAction;

class SendFollowupsCommand extends Command
{
    protected $signature = 'tradepool:followups {--dry-run : Chỉ đếm, không gửi}';

    protected $description = 'Gửi link hỏi tái đặt 30/90 ngày tới hạn và chuyển mốc không trả lời sang hàng đợi gọi điện';

    public function handle(DispatchDueFollowupsAction $dispatch): int
    {
        $result = $dispatch->handle((bool) $this->option('dry-run'));

        $this->info(__('Gửi link: :sent · Chuyển gọi điện (không có email): :call · Quá hạn trả lời: :overdue', [
            'sent' => $result['sent'],
            'call' => $result['call_queue'],
            'overdue' => $result['overdue'],
        ]));

        return self::SUCCESS;
    }
}

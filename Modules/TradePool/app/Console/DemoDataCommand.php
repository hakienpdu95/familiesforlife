<?php

namespace Modules\TradePool\Console;

use Illuminate\Console\Command;
use Modules\TradePool\Database\Seeders\TradePoolDemoSeeder;
use Modules\TradePool\Features\Demo\Actions\PurgeDemoDataAction;
use Modules\TradePool\Support\DemoData;

class DemoDataCommand extends Command
{
    protected $signature = 'tradepool:demo
        {--fresh : Xoá dữ liệu demo cũ rồi tạo lại}
        {--purge : Chỉ xoá dữ liệu demo}
        {--force : Cho phép chạy trên production}';

    protected $description = 'Tạo/xoá dữ liệu demo Trade-Pool (cơ sở, bên mua, báo giá, thương vụ, mốc, theo dõi 30/90, cảnh báo)';

    public function handle(PurgeDemoDataAction $purge): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error(__('Đang ở production — thêm --force nếu thực sự muốn chạy.'));

            return self::FAILURE;
        }

        if ($this->option('purge') || $this->option('fresh')) {
            $this->table(['subjects', 'products', 'buyers', 'deals', 'items', 'milestones', 'links', 'alerts'], [array_values($purge->handle())]);

            if ($this->option('purge')) {
                return self::SUCCESS;
            }
        }

        if (DemoData::exists()) {
            $this->warn(__('Dữ liệu demo Trade-Pool đã có. Chạy với --fresh để tạo lại.'));

            return self::SUCCESS;
        }

        $seeder = new TradePoolDemoSeeder;
        $seeder->setCommand($this);
        $seeder->setContainer($this->laravel);
        $seeder->__invoke();

        $this->info(__('Đã tạo dữ liệu demo Trade-Pool.'));
        $this->newLine();
        $this->line(__('Link công khai để thử (mở ở cửa sổ ẩn danh):'));

        foreach ($seeder->links as $label => $url) {
            $this->line('  • '.$label.': '.$url);
        }

        return self::SUCCESS;
    }
}

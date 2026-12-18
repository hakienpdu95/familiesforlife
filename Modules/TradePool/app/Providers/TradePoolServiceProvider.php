<?php

namespace Modules\TradePool\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\TradePool\Console\ComputeReliabilityCommand;
use Modules\TradePool\Console\DemoDataCommand;
use Modules\TradePool\Console\SendAlertsCommand;
use Modules\TradePool\Console\SendFollowupsCommand;
use Modules\TradePool\Console\SendHeadroomRemindersCommand;
use Nwidart\Modules\Support\ModuleServiceProvider;

class TradePoolServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'TradePool';

    protected string $nameLower = 'tradepool';

    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->commands([SendHeadroomRemindersCommand::class, SendFollowupsCommand::class, SendAlertsCommand::class, ComputeReliabilityCommand::class, DemoDataCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('tradepool:headroom-reminders')->dailyAt('08:00')->withoutOverlapping()->onOneServer();
            $schedule->command('tradepool:reliability')->dailyAt('07:30')->withoutOverlapping()->onOneServer();
            $schedule->command('tradepool:followups')->dailyAt('08:30')->withoutOverlapping()->onOneServer();
            $schedule->command('tradepool:alerts')->dailyAt('09:00')->withoutOverlapping()->onOneServer();
        });
    }
}

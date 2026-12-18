<?php

namespace Modules\TradePool\Console;

use Illuminate\Console\Command;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Features\AccessLinks\Actions\IssueAccessLinkAction;
use Modules\TradePool\Models\TradeSupplierProfile;
use Throwable;

class SendHeadroomRemindersCommand extends Command
{
    protected $signature = 'tradepool:headroom-reminders {--dry-run : Chỉ liệt kê, không gửi}';

    protected $description = 'Gửi link cập nhật dư địa cho cơ sở đủ điều kiện đã tới chu kỳ nhắc';

    public function handle(IssueAccessLinkAction $issue): int
    {
        $due = TradeSupplierProfile::query()
            ->where('eligibility', SupplierEligibility::ELIGIBLE)
            ->whereNotNull('contact_email')
            ->whereHas('productProfiles', fn ($q) => $q->where('is_listed', true))
            ->with('ocopSubject:id,name')
            ->get()
            ->filter(fn (TradeSupplierProfile $p) => $p->last_reminded_at === null
                || $p->last_reminded_at->lte(now()->subDays($p->reminder_cycle_days)));

        $sent = 0;

        foreach ($due as $profile) {
            if ($this->option('dry-run')) {
                $this->line("- {$profile->ocopSubject?->name}");

                continue;
            }

            try {
                $issue->handle($profile, AccessLinkChannel::EMAIL);
                $sent++;
            } catch (Throwable $e) {
                report($e);
                $this->warn("! {$profile->ocopSubject?->name}: {$e->getMessage()}");
            }
        }

        $this->info($this->option('dry-run') ? "{$due->count()} cơ sở tới hạn nhắc." : "Đã gửi {$sent}/{$due->count()} link.");

        return self::SUCCESS;
    }
}

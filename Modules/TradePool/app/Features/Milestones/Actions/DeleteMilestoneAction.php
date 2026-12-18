<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Features\Deals\Actions\SyncDealItemStageAction;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\TradeAccessLink;

class DeleteMilestoneAction
{
    use AsAction;

    public function handle(DealMilestone $milestone): void
    {
        $external = $milestone->confirmations()
            ->whereIn('party', [ConfirmationParty::BUYER, ConfirmationParty::SUPPLIER])
            ->exists();

        if ($external) {
            throw ValidationException::withMessages(['milestone' => __('Mốc đã có xác nhận của bên mua/cơ sở — sửa số liệu thay vì xoá.')]);
        }

        $item = $milestone->loadMissing('dealItem')->dealItem;

        DB::transaction(function () use ($milestone, $item): void {
            TradeAccessLink::query()->where('deal_milestone_id', $milestone->id)->active()->update(['revoked_at' => now()]);
            $milestone->delete();
            SyncDealItemStageAction::make()->handle($item->refresh());
        });
    }
}

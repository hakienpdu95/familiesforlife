<?php

namespace Modules\TradePool\Features\Followups\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\FollowupCheckpoint;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Features\AccessLinks\Actions\IssueDealLinkAction;
use Modules\TradePool\Features\Followups\Actions\AnswerFollowupAction;
use Modules\TradePool\Features\Followups\Actions\SkipFollowupAction;
use Modules\TradePool\Features\Followups\Http\Requests\FollowupAnswerRequest;
use Modules\TradePool\Features\Followups\Queries\ListDisputedMilestonesHandler;
use Modules\TradePool\Features\Followups\Queries\ListDisputedMilestonesQuery;
use Modules\TradePool\Models\DealFollowup;

class FollowupAdminController extends Controller
{
    public function index(ListDisputedMilestonesHandler $disputed): View
    {
        return view('tradepool::admin.followups.index', [
            'statuses' => ['all' => __('Tất cả'), ...FollowupStatus::options()],
            'checkpoints' => FollowupCheckpoint::options(),
            'disputedRows' => $disputed->handle(new ListDisputedMilestonesQuery)->all(),
        ]);
    }

    public function answer(FollowupAnswerRequest $request, DealFollowup $followup, AnswerFollowupAction $action): RedirectResponse
    {
        $action->handle(
            $followup,
            ConfirmationParty::ADMIN,
            $request->boolean('reordered'),
            $request->input('blocker'),
            $request->input('blocker_note'),
        );

        return back()->with('success', __('Đã ghi kết quả :checkpoint.', ['checkpoint' => $followup->checkpoint->label()]));
    }

    public function skip(Request $request, DealFollowup $followup, SkipFollowupAction $action): RedirectResponse
    {
        $validated = $request->validate(['note' => ['required', 'string', 'max:255']]);

        $action->handle($followup, $validated['note']);

        return back()->with('success', __('Đã bỏ qua mốc theo dõi.'));
    }

    public function link(Request $request, DealFollowup $followup, IssueDealLinkAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'party' => ['required', Rule::enum(AccessLinkParty::class)],
            'channel' => ['required', Rule::enum(AccessLinkChannel::class)],
        ]);
        $party = AccessLinkParty::from($validated['party']);
        $channel = AccessLinkChannel::from($validated['channel']);

        $result = $action->handle($followup, $party, $channel);

        if ($followup->status === FollowupStatus::SCHEDULED || $followup->status === FollowupStatus::OVERDUE) {
            $followup->update(['status' => FollowupStatus::SENT, 'sent_at' => now()]);
        }

        return redirect()->to(url()->previous().'#followup-'.$followup->uuid)
            ->with('success', $channel === AccessLinkChannel::EMAIL
                ? __('Đã gửi link hỏi tái đặt cho :party.', ['party' => $party->label()])
                : __('Đã tạo link hỏi tái đặt cho :party.', ['party' => $party->label()]))
            ->with('issued_link_url', $result['url'])
            ->with('issued_link_label', __(':party — :checkpoint', ['party' => $party->label(), 'checkpoint' => $followup->checkpoint->label()]));
    }
}

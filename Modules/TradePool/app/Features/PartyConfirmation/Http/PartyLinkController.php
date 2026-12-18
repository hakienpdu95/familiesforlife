<?php

namespace Modules\TradePool\Features\PartyConfirmation\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\AccessLinkPurpose;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\FollowupBlocker;
use Modules\TradePool\Features\AccessLinks\Actions\IssueAccessLinkAction;
use Modules\TradePool\Features\Milestones\Data\ConfirmationData;
use Modules\TradePool\Features\PartyConfirmation\Actions\SubmitConfirmationViaLinkAction;
use Modules\TradePool\Features\PartyConfirmation\Actions\SubmitFollowupViaLinkAction;
use Modules\TradePool\Features\PartyConfirmation\Queries\GetPartyLinkFormHandler;
use Modules\TradePool\Features\PartyConfirmation\Queries\GetPartyLinkFormQuery;
use Modules\TradePool\Models\TradeAccessLink;
use Symfony\Component\HttpFoundation\Response;

class PartyLinkController extends Controller
{
    public function show(Request $request, GetPartyLinkFormHandler $handler): Response
    {
        $link = $this->link($request);
        $form = $handler->handle(new GetPartyLinkFormQuery($link));

        if ($form === null) {
            return response()->view('tradepool::link.expired', [], 410);
        }

        if ($link->first_opened_at === null) {
            $link->forceFill(['first_opened_at' => now()])->save();
        }

        $view = $link->purpose === AccessLinkPurpose::FOLLOWUP_CHECK ? 'tradepool::link.followup' : 'tradepool::link.confirm';

        return response()->view($view, [
            ...$form,
            'storeUrl' => IssueAccessLinkAction::storeUrl($link),
            'decisions' => ConfirmationDecision::options(),
            'blockers' => FollowupBlocker::options(),
        ]);
    }

    public function store(
        Request $request,
        GetPartyLinkFormHandler $handler,
        SubmitConfirmationViaLinkAction $confirm,
        SubmitFollowupViaLinkAction $followup,
    ): Response {
        $link = $this->link($request);

        if ($handler->handle(new GetPartyLinkFormQuery($link)) === null) {
            return response()->view('tradepool::link.expired', [], 410);
        }

        if ($link->purpose === AccessLinkPurpose::FOLLOWUP_CHECK) {
            $validated = $request->validate([
                'reordered' => ['required', 'boolean'],
                'blocker' => ['nullable', 'required_if:reordered,0', Rule::enum(FollowupBlocker::class)],
                'blocker_note' => ['nullable', 'string', 'max:1000'],
            ], ['blocker.required_if' => __('Chọn lý do chưa đặt lại.')], ['reordered' => __('Đã đặt lại'), 'blocker_note' => __('Ghi chú')]);

            $followup->handle($link, (bool) $validated['reordered'], $validated['blocker'] ?? null, $validated['blocker_note'] ?? null, $request);

            return $this->back($link, __('Đã ghi nhận. Cảm ơn bạn!'));
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::enum(ConfirmationDecision::class)],
            'confirmed_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'confirmed_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'quality_rating' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000', 'required_if:decision,disputed'],
        ], ['comment.required_if' => __('Ghi rõ điểm sai lệch.')], [
            'decision' => __('Kết quả'),
            'confirmed_qty' => __('Số lượng'),
            'confirmed_amount' => __('Số tiền'),
            'quality_rating' => __('Đánh giá chất lượng'),
        ]);

        $confirm->handle($link, ConfirmationData::from($validated), $request);

        return $this->back($link, __('Đã ghi nhận xác nhận. Cảm ơn bạn!'));
    }

    private function back(TradeAccessLink $link, string $message): RedirectResponse
    {
        return redirect()->to(IssueAccessLinkAction::showUrl($link))->with('success', $message);
    }

    private function link(Request $request): TradeAccessLink
    {
        return $request->attributes->get('tradeAccessLink');
    }
}

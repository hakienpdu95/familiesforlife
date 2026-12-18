<?php

namespace Modules\TradePool\Features\Milestones\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Features\AccessLinks\Actions\IssueDealLinkAction;
use Modules\TradePool\Features\Milestones\Actions\ConfirmMilestoneAction;
use Modules\TradePool\Features\Milestones\Actions\DeleteMilestoneAction;
use Modules\TradePool\Features\Milestones\Actions\RecordMilestoneAction;
use Modules\TradePool\Features\Milestones\Actions\UpdateMilestoneAction;
use Modules\TradePool\Features\Milestones\Data\ConfirmationData;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Features\Milestones\Http\Requests\ConfirmationRequest;
use Modules\TradePool\Features\Milestones\Http\Requests\MilestoneRequest;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MilestoneAdminController extends Controller
{
    public function store(MilestoneRequest $request, DealItem $item, RecordMilestoneAction $action): RedirectResponse
    {
        $milestone = $action->handle(
            $item,
            MilestoneData::from($request->milestoneAttributes()),
            $request->file('evidence', []),
            $request->file('photos', []),
        );

        return redirect()->to(route('backend.trade-pool.deal-items.show', $item).'#milestone-'.$milestone->uuid)
            ->with('success', __('Đã ghi mốc :type.', ['type' => $milestone->type->label()]));
    }

    public function update(MilestoneRequest $request, DealMilestone $milestone, UpdateMilestoneAction $action): RedirectResponse
    {
        $result = $action->handle(
            $milestone,
            MilestoneData::from($request->milestoneAttributes()),
            $request->file('evidence', []),
            $request->file('photos', []),
        );

        return back()->with('success', $result['confirmations_reset'] > 0
            ? __('Đã lưu. Số liệu thay đổi nên :count xác nhận của bên mua/cơ sở đã bị huỷ — cần gửi lại link xác nhận.', ['count' => $result['confirmations_reset']])
            : __('Đã lưu mốc.'));
    }

    public function destroy(DealMilestone $milestone, DeleteMilestoneAction $action): RedirectResponse
    {
        $action->handle($milestone);

        return back()->with('success', __('Đã xoá mốc.'));
    }

    public function confirm(ConfirmationRequest $request, DealMilestone $milestone, ConfirmMilestoneAction $action): RedirectResponse
    {
        $action->handle($milestone, ConfirmationParty::ADMIN, ConfirmationData::from($request->validated()));

        return back()->with('success', __('Đã ghi nhận kết quả đối soát của đầu mối.'));
    }

    public function link(Request $request, DealMilestone $milestone, IssueDealLinkAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'party' => ['required', Rule::enum(AccessLinkParty::class)],
            'channel' => ['required', Rule::enum(AccessLinkChannel::class)],
        ]);
        $party = AccessLinkParty::from($validated['party']);
        $channel = AccessLinkChannel::from($validated['channel']);

        $result = $action->handle($milestone, $party, $channel);

        return redirect()->to(url()->previous().'#milestone-'.$milestone->uuid)
            ->with('success', $channel === AccessLinkChannel::EMAIL
                ? __('Đã gửi link xác nhận cho :party.', ['party' => $party->label()])
                : __('Đã tạo link xác nhận cho :party. Link cũ (nếu có) đã bị thu hồi.', ['party' => $party->label()]))
            ->with('issued_link_url', $result['url'])
            ->with('issued_link_label', __(':party — :type', ['party' => $party->label(), 'type' => $milestone->type->label()]));
    }

    public function media(DealMilestone $milestone, string $media): StreamedResponse
    {
        /** @var Media $file */
        $file = $milestone->media()
            ->whereIn('collection_name', [DealMilestone::EVIDENCE_COLLECTION, DealMilestone::PHOTO_COLLECTION])
            ->where('uuid', $media)
            ->firstOrFail();

        return Storage::disk($file->disk)->response($file->getPathRelativeToRoot(), $file->file_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

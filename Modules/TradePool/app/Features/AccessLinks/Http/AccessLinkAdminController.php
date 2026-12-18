<?php

namespace Modules\TradePool\Features\AccessLinks\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Features\AccessLinks\Actions\IssueAccessLinkAction;
use Modules\TradePool\Features\AccessLinks\Actions\RevokeAccessLinkAction;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeSupplierProfile;

class AccessLinkAdminController extends Controller
{
    public function store(Request $request, TradeSupplierProfile $supplier, IssueAccessLinkAction $action): RedirectResponse
    {
        $validated = $request->validate(['channel' => ['required', Rule::enum(AccessLinkChannel::class)]]);
        $channel = AccessLinkChannel::from($validated['channel']);

        $result = $action->handle($supplier, $channel);

        return back()
            ->with('success', $channel === AccessLinkChannel::EMAIL
                ? __('Đã gửi link cập nhật tới :email. Link cũ (nếu có) đã bị thu hồi.', ['email' => $supplier->contact_email])
                : __('Đã tạo link mới. Link cũ (nếu có) đã bị thu hồi.'))
            ->with('issued_link_url', $result['url']);
    }

    public function destroy(TradeSupplierProfile $supplier, TradeAccessLink $accessLink, RevokeAccessLinkAction $action): RedirectResponse
    {
        abort_unless($accessLink->ocop_subject_id === $supplier->ocop_subject_id, 404);

        $action->handle($accessLink);

        return back()->with('success', __('Đã thu hồi link.'));
    }
}

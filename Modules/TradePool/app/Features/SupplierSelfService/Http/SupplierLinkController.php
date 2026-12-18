<?php

namespace Modules\TradePool\Features\SupplierSelfService\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Features\AccessLinks\Actions\IssueAccessLinkAction;
use Modules\TradePool\Features\SupplierSelfService\Actions\SubmitHeadroomViaLinkAction;
use Modules\TradePool\Features\SupplierSelfService\Queries\GetSupplierLinkFormHandler;
use Modules\TradePool\Features\SupplierSelfService\Queries\GetSupplierLinkFormQuery;
use Modules\TradePool\Models\TradeAccessLink;

class SupplierLinkController extends Controller
{
    public function show(Request $request, GetSupplierLinkFormHandler $handler): View
    {
        $link = $this->link($request);

        if ($link->first_opened_at === null) {
            $link->forceFill(['first_opened_at' => now()])->save();
        }

        return view('tradepool::link.headroom', [
            ...$handler->handle(new GetSupplierLinkFormQuery($link)),
            'storeUrl' => IssueAccessLinkAction::storeUrl($link),
            'availabilities' => HeadroomAvailability::cases(),
        ]);
    }

    public function store(Request $request, SubmitHeadroomViaLinkAction $action): RedirectResponse
    {
        $link = $this->link($request);

        $validated = $request->validate([
            'entries' => ['required', 'array', 'max:200'],
            'entries.*.availability' => ['nullable', Rule::enum(HeadroomAvailability::class)],
            'entries.*.available_qty' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'entries.*.valid_until' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $saved = $action->handle($link, $validated['entries'], $request);

        return redirect()->to(IssueAccessLinkAction::showUrl($link))
            ->with('success', $saved > 0
                ? __('Đã lưu :count sản phẩm. Cảm ơn bạn!', ['count' => $saved])
                : __('Không có thay đổi nào cần lưu.'));
    }

    private function link(Request $request): TradeAccessLink
    {
        return $request->attributes->get('tradeAccessLink');
    }
}

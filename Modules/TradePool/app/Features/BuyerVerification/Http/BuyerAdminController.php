<?php

namespace Modules\TradePool\Features\BuyerVerification\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Enums\BuyerType;
use Modules\TradePool\Features\BuyerVerification\Actions\ChangeBuyerStatusAction;
use Modules\TradePool\Features\BuyerVerification\Actions\CreateBuyerProfileAction;
use Modules\TradePool\Features\BuyerVerification\Actions\SetPublicReferenceConsentAction;
use Modules\TradePool\Features\BuyerVerification\Actions\UpdateBuyerProfileAction;
use Modules\TradePool\Features\BuyerVerification\Data\BuyerProfileData;
use Modules\TradePool\Features\BuyerVerification\Http\Requests\BuyerProfileRequest;
use Modules\TradePool\Models\BuyerProfile;

class BuyerAdminController extends Controller
{
    public function index(): View
    {
        return view('tradepool::admin.buyers.index', [
            'statuses' => BuyerStatus::options(),
            'types' => BuyerType::options(),
        ]);
    }

    public function create(): View
    {
        return view('tradepool::admin.buyers.form', $this->formData(null));
    }

    public function store(BuyerProfileRequest $request, CreateBuyerProfileAction $action): RedirectResponse
    {
        $buyer = $action->handle(BuyerProfileData::from($request->validated()));

        return redirect()->route('backend.trade-pool.buyers.edit', $buyer)->with('success', __('Đã tạo hồ sơ bên mua.'));
    }

    public function edit(BuyerProfile $buyer): View
    {
        return view('tradepool::admin.buyers.form', $this->formData($buyer->load(['verifiedBy:id,name', 'user:id,name,email'])));
    }

    public function update(BuyerProfileRequest $request, BuyerProfile $buyer, UpdateBuyerProfileAction $action): RedirectResponse
    {
        $action->handle($buyer, BuyerProfileData::from($request->validated()));

        return back()->with('success', __('Đã lưu hồ sơ bên mua.'));
    }

    public function status(Request $request, BuyerProfile $buyer, ChangeBuyerStatusAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(BuyerStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $action->handle($buyer, BuyerStatus::from($validated['status']), $validated['reason'] ?? null);

        return back()->with('success', __('Đã cập nhật trạng thái: :status.', ['status' => $buyer->status->label()]));
    }

    public function consent(Request $request, BuyerProfile $buyer, SetPublicReferenceConsentAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'allow_public_reference' => ['required', 'boolean'],
            'public_reference_note' => ['nullable', 'string', 'max:255'],
        ]);

        $action->handle($buyer, (bool) $validated['allow_public_reference'], $validated['public_reference_note'] ?? null);

        return back()->with('success', __('Đã cập nhật đồng ý nêu tên trong báo cáo.'));
    }

    /** @return array<string, mixed> */
    private function formData(?BuyerProfile $buyer): array
    {
        return [
            'buyer' => $buyer,
            'types' => BuyerType::cases(),
            'statuses' => BuyerStatus::cases(),
            'provinces' => Province::where('is_active', true)->orderBy('name')->get(['province_code', 'name']),
        ];
    }
}

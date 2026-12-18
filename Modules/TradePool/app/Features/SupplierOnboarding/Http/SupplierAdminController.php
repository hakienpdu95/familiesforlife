<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\RecognitionKind;
use Modules\TradePool\Enums\RecognitionLevel;
use Modules\TradePool\Enums\SupplierEligibility;
use Modules\TradePool\Features\SupplierOnboarding\Actions\ChangeSupplierEligibilityAction;
use Modules\TradePool\Features\SupplierOnboarding\Actions\EnrollSupplierAction;
use Modules\TradePool\Features\SupplierOnboarding\Actions\UpdateSupplierProfileAction;
use Modules\TradePool\Features\SupplierOnboarding\Data\SupplierProfileData;
use Modules\TradePool\Features\SupplierOnboarding\Http\Requests\SupplierProfileRequest;
use Modules\TradePool\Features\SupplierOnboarding\Http\Resources\RecognitionRowResource;
use Modules\TradePool\Features\SupplierOnboarding\Http\Resources\SupplierProductRowResource;
use Modules\TradePool\Features\SupplierOnboarding\Queries\GetSupplierOverviewHandler;
use Modules\TradePool\Features\SupplierOnboarding\Queries\GetSupplierOverviewQuery;
use Modules\TradePool\Models\TradeSupplierProfile;

class SupplierAdminController extends Controller
{
    public function index(): View
    {
        return view('tradepool::admin.suppliers.index', [
            'eligibilities' => SupplierEligibility::options(),
            'provinces' => $this->provinces(),
        ]);
    }

    public function create(): View
    {
        return view('tradepool::admin.suppliers.create', ['provinces' => $this->provinces()]);
    }

    public function store(Request $request, EnrollSupplierAction $action): RedirectResponse
    {
        $validated = $request->validate(['ocop_subject_id' => ['required', 'integer', 'exists:ocop_subjects,id']]);

        $profile = $action->handle(OcopSubject::findOrFail($validated['ocop_subject_id']));

        return redirect()->route('backend.trade-pool.suppliers.show', $profile)
            ->with('success', __('Đã thêm cơ sở vào danh sách nhà cung cấp B2B. Bổ sung hồ sơ để duyệt vào Pool.'));
    }

    public function show(Request $request, TradeSupplierProfile $supplier, GetSupplierOverviewHandler $handler): View
    {
        $overview = $handler->handle(new GetSupplierOverviewQuery($supplier));

        return view('tradepool::admin.suppliers.show', [
            ...$overview,
            'productRows' => SupplierProductRowResource::collection($overview['products'])->resolve($request),
            'recognitionRows' => RecognitionRowResource::collection($overview['recognitions'])->resolve($request),
            'eligibilities' => SupplierEligibility::cases(),
            'recognitionKinds' => RecognitionKind::cases(),
            'recognitionLevels' => RecognitionLevel::cases(),
            'channels' => AccessLinkChannel::cases(),
        ]);
    }

    public function update(SupplierProfileRequest $request, TradeSupplierProfile $supplier, UpdateSupplierProfileAction $action): RedirectResponse
    {
        $action->handle($supplier, SupplierProfileData::from($request->validated()));

        return back()->with('success', __('Đã lưu hồ sơ B2B.'));
    }

    public function eligibility(Request $request, TradeSupplierProfile $supplier, ChangeSupplierEligibilityAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'eligibility' => ['required', Rule::enum(SupplierEligibility::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $action->handle($supplier, SupplierEligibility::from($validated['eligibility']), $validated['reason'] ?? null);

        return back()->with('success', __('Đã cập nhật trạng thái: :status.', ['status' => $supplier->eligibility->label()]));
    }

    /** @return array<string, string> */
    private function provinces(): array
    {
        return Province::where('is_active', true)->orderBy('name')->pluck('name', 'province_code')->all();
    }
}

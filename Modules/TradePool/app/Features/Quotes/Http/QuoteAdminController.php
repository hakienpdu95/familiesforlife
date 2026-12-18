<?php

namespace Modules\TradePool\Features\Quotes\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Ocop\Models\OcopCategory;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Enums\PriceBasis;
use Modules\TradePool\Features\Quotes\Actions\CreateQuoteAction;
use Modules\TradePool\Features\Quotes\Actions\RenderQuotePdfAction;
use Modules\TradePool\Features\Quotes\Http\Requests\QuoteRequest;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\TradeQuote;
use Modules\TradePool\Support\PriceBasisVisibility;
use Spatie\LaravelPdf\PdfBuilder;

class QuoteAdminController extends Controller
{
    public function index(): View
    {
        return view('tradepool::admin.quotes.index');
    }

    public function create(Request $request): View
    {
        return view('tradepool::admin.quotes.create', [
            'buyers' => BuyerProfile::where('status', BuyerStatus::VERIFIED)->orderBy('organization_name')->get(['id', 'organization_name']),
            'categoryTree' => OcopCategory::flatTree(),
            'selectedBuyerId' => $request->integer('buyer_profile_id') ?: null,
            'defaultValidDays' => (int) config('tradepool.quote_valid_days', 14),
        ]);
    }

    public function store(QuoteRequest $request, CreateQuoteAction $action): RedirectResponse
    {
        $validated = $request->validated();

        $quote = $action->handle(
            BuyerProfile::findOrFail($validated['buyer_profile_id']),
            array_map('floatval', array_filter($validated['quantities'], 'filled')),
            $validated['terms'] ?? null,
            $validated['valid_days'] ?? null,
        );

        return redirect()->route('backend.trade-pool.quotes.show', $quote)->with('success', __('Đã tạo báo giá :code.', ['code' => $quote->code]));
    }

    public function show(TradeQuote $quote): View
    {
        $showBasis = PriceBasisVisibility::visible();

        return view('tradepool::admin.quotes.show', [
            'quote' => $quote->load(['buyerProfile', 'createdBy:id,name']),
            'itemRows' => collect($quote->items)->map(fn (array $item) => [
                ...$item,
                'price_basis_label' => $showBasis ? PriceBasis::tryFrom((string) ($item['price_basis'] ?? ''))?->label() : null,
            ])->values()->all(),
        ]);
    }

    public function pdf(TradeQuote $quote, RenderQuotePdfAction $action): PdfBuilder
    {
        return $action->handle($quote);
    }
}

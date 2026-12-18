<?php

use Illuminate\Support\Facades\Route;
use Modules\TradePool\Features\AccessLinks\Http\AccessLinkAdminController;
use Modules\TradePool\Features\AccessLinks\Http\AccessLinkDispatchController;
use Modules\TradePool\Features\AccessLinks\Http\Middleware\EnsureValidAccessLink;
use Modules\TradePool\Features\Alerts\Http\AlertAdminController;
use Modules\TradePool\Features\Alerts\Http\AlertApiController;
use Modules\TradePool\Features\BuyerVerification\Http\BuyerAdminController;
use Modules\TradePool\Features\BuyerVerification\Http\BuyerApiController;
use Modules\TradePool\Features\Deals\Http\DealAdminController;
use Modules\TradePool\Features\Deals\Http\DealApiController;
use Modules\TradePool\Features\Deals\Http\DealItemAdminController;
use Modules\TradePool\Features\Followups\Http\FollowupAdminController;
use Modules\TradePool\Features\Followups\Http\FollowupApiController;
use Modules\TradePool\Features\Milestones\Http\MilestoneAdminController;
use Modules\TradePool\Features\Quotes\Http\QuoteAdminController;
use Modules\TradePool\Features\Quotes\Http\QuoteApiController;
use Modules\TradePool\Features\Reports\Http\ReportAdminController;
use Modules\TradePool\Features\SupplierOnboarding\Http\ProductProfileAdminController;
use Modules\TradePool\Features\SupplierOnboarding\Http\RecognitionAdminController;
use Modules\TradePool\Features\SupplierOnboarding\Http\SupplierAdminController;
use Modules\TradePool\Features\SupplierOnboarding\Http\SupplierApiController;
use Modules\TradePool\Features\SupplyHeadroom\Http\HeadroomAdminController;
use Modules\TradePool\Features\SupplyHeadroom\Http\HeadroomApiController;
use Modules\TradePool\Features\WholesalePricing\Http\PriceTierAdminController;

Route::middleware(['auth'])->prefix('dashboard/trade-pool')->name('backend.trade-pool.')->group(function (): void {
    Route::middleware('can:trade-pool.manage')->group(function (): void {
        Route::get('suppliers', [SupplierAdminController::class, 'index'])->name('suppliers.index');
        Route::get('suppliers/create', [SupplierAdminController::class, 'create'])->name('suppliers.create');
        Route::post('suppliers', [SupplierAdminController::class, 'store'])->name('suppliers.store');
        Route::get('suppliers/{supplier}', [SupplierAdminController::class, 'show'])->name('suppliers.show');
        Route::put('suppliers/{supplier}', [SupplierAdminController::class, 'update'])->name('suppliers.update');
        Route::post('suppliers/{supplier}/eligibility', [SupplierAdminController::class, 'eligibility'])->name('suppliers.eligibility');

        Route::post('suppliers/{supplier}/recognitions', [RecognitionAdminController::class, 'store'])->name('recognitions.store');
        Route::delete('suppliers/{supplier}/recognitions/{recognition}', [RecognitionAdminController::class, 'destroy'])->name('recognitions.destroy');
        Route::get('recognitions/{recognition}/certificates/{media}', [RecognitionAdminController::class, 'certificate'])->name('recognitions.certificate');

        Route::post('suppliers/{supplier}/links', [AccessLinkAdminController::class, 'store'])
            ->middleware('throttle:20,1')->name('links.store');
        Route::delete('suppliers/{supplier}/links/{accessLink}', [AccessLinkAdminController::class, 'destroy'])->name('links.destroy');

        Route::get('products/{product}', [ProductProfileAdminController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductProfileAdminController::class, 'update'])->name('products.update');
        Route::post('products/{product}/headroom', [HeadroomAdminController::class, 'store'])->name('headroom.store');

        Route::get('headroom', [HeadroomAdminController::class, 'index'])->name('headroom.index');

        Route::get('alerts', [AlertAdminController::class, 'index'])->name('alerts.index');
        Route::post('alerts/{alert}/acknowledge', [AlertAdminController::class, 'acknowledge'])->name('alerts.acknowledge');

        Route::get('buyers', [BuyerAdminController::class, 'index'])->name('buyers.index');
        Route::get('buyers/create', [BuyerAdminController::class, 'create'])->name('buyers.create');
        Route::post('buyers', [BuyerAdminController::class, 'store'])->name('buyers.store');
        Route::get('buyers/{buyer}', [BuyerAdminController::class, 'edit'])->name('buyers.edit');
        Route::put('buyers/{buyer}', [BuyerAdminController::class, 'update'])->name('buyers.update');
        Route::post('buyers/{buyer}/consent', [BuyerAdminController::class, 'consent'])->name('buyers.consent');
    });

    Route::post('buyers/{buyer}/status', [BuyerAdminController::class, 'status'])
        ->middleware('can:trade-pool.verify-buyers')->name('buyers.status');

    Route::middleware(['can:trade-pool.manage', 'can:trade-pool.view-prices'])->group(function (): void {
        Route::post('products/{product}/prices', [PriceTierAdminController::class, 'store'])->name('prices.store');

        Route::get('quotes', [QuoteAdminController::class, 'index'])->name('quotes.index');
        Route::get('quotes/create', [QuoteAdminController::class, 'create'])->name('quotes.create');
        Route::post('quotes', [QuoteAdminController::class, 'store'])->name('quotes.store');
        Route::get('quotes/{quote}', [QuoteAdminController::class, 'show'])->name('quotes.show');
        Route::get('quotes/{quote}/pdf', [QuoteAdminController::class, 'pdf'])->name('quotes.pdf');

        Route::get('deals', [DealAdminController::class, 'index'])->name('deals.index');
        Route::get('deals/create', [DealAdminController::class, 'create'])->name('deals.create');
        Route::post('deals', [DealAdminController::class, 'store'])->name('deals.store');
        Route::get('deals/{deal}', [DealAdminController::class, 'show'])->name('deals.show');
        Route::put('deals/{deal}', [DealAdminController::class, 'update'])->name('deals.update');
        Route::post('deals/{deal}/items', [DealItemAdminController::class, 'store'])->name('deal-items.store');

        Route::get('deal-items/{item}', [DealItemAdminController::class, 'show'])->name('deal-items.show');
        Route::put('deal-items/{item}', [DealItemAdminController::class, 'update'])->name('deal-items.update');
        Route::post('deal-items/{item}/drop', [DealItemAdminController::class, 'drop'])->name('deal-items.drop');
        Route::post('deal-items/{item}/replace', [DealItemAdminController::class, 'replace'])->name('deal-items.replace');
        Route::post('deal-items/{item}/milestones', [MilestoneAdminController::class, 'store'])->name('milestones.store');

        Route::put('milestones/{milestone}', [MilestoneAdminController::class, 'update'])->name('milestones.update');
        Route::delete('milestones/{milestone}', [MilestoneAdminController::class, 'destroy'])->name('milestones.destroy');
        Route::post('milestones/{milestone}/confirm', [MilestoneAdminController::class, 'confirm'])->name('milestones.confirm');
        Route::post('milestones/{milestone}/links', [MilestoneAdminController::class, 'link'])->middleware('throttle:20,1')->name('milestones.links');
        Route::get('milestones/{milestone}/media/{media}', [MilestoneAdminController::class, 'media'])->name('milestones.media');

        Route::get('followups', [FollowupAdminController::class, 'index'])->name('followups.index');
        Route::post('followups/{followup}/answer', [FollowupAdminController::class, 'answer'])->name('followups.answer');
        Route::post('followups/{followup}/skip', [FollowupAdminController::class, 'skip'])->name('followups.skip');
        Route::post('followups/{followup}/links', [FollowupAdminController::class, 'link'])->middleware('throttle:20,1')->name('followups.links');
    });
});

Route::middleware(['auth', 'can:trade-pool.reports'])->prefix('dashboard/trade-pool/reports')->name('backend.trade-pool.reports.')->group(function (): void {
    Route::get('/', [ReportAdminController::class, 'index'])->name('index');
    Route::get('export', [ReportAdminController::class, 'export'])->middleware('throttle:10,1')->name('export');
    Route::get('pdf', [ReportAdminController::class, 'pdf'])->middleware('throttle:10,1')->name('pdf');
});

Route::middleware(['auth'])->prefix('backend/api/trade-pool')->name('backend.api.trade-pool.')->group(function (): void {
    Route::middleware('can:trade-pool.manage')->group(function (): void {
        Route::get('suppliers', [SupplierApiController::class, 'index'])->name('suppliers');
        Route::get('enrollable-subjects', [SupplierApiController::class, 'enrollable'])->name('enrollable-subjects');
        Route::get('headroom', [HeadroomApiController::class, 'index'])->name('headroom');
        Route::get('buyers', [BuyerApiController::class, 'index'])->name('buyers');
        Route::get('alerts', [AlertApiController::class, 'index'])->name('alerts');
    });

    Route::middleware(['can:trade-pool.manage', 'can:trade-pool.view-prices'])->group(function (): void {
        Route::get('quotes', [QuoteApiController::class, 'index'])->name('quotes');
        Route::get('quotable-products', [QuoteApiController::class, 'quotable'])->name('quotable-products');
        Route::get('deals', [DealApiController::class, 'index'])->name('deals');
        Route::get('followups', [FollowupApiController::class, 'index'])->name('followups');
    });
});

Route::middleware([EnsureValidAccessLink::class, 'throttle:20,1'])->prefix('tp/l')->name('trade-pool.link.')->group(function (): void {
    Route::get('{link}', [AccessLinkDispatchController::class, 'show'])->name('show');
    Route::post('{link}', [AccessLinkDispatchController::class, 'store'])->name('store');
});

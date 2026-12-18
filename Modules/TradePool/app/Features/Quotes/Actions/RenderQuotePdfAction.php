<?php

namespace Modules\TradePool\Features\Quotes\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\TradeQuote;
use Modules\TradePool\Support\PriceBasisVisibility;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class RenderQuotePdfAction
{
    use AsAction;

    public function handle(TradeQuote $quote): PdfBuilder
    {
        $quote->loadMissing('buyerProfile');

        activity()->performedOn($quote)->event('downloaded')->log('downloaded');

        return Pdf::view('tradepool::quotes.pdf', [
            'quote' => $quote,
            'buyer' => $quote->buyerProfile,
            'showBasis' => PriceBasisVisibility::visible(),
            'watermark' => __('Dành riêng cho :name — :code', ['name' => $quote->buyerProfile->organization_name, 'code' => $quote->code]),
        ])
            ->format('a4')
            ->margins(14, 12, 16, 12)
            ->name($quote->code.'.pdf')
            ->download();
    }
}

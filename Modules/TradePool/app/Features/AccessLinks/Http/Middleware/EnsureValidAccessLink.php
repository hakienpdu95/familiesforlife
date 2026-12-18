<?php

namespace Modules\TradePool\Features\AccessLinks\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\TradePool\Models\TradeAccessLink;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidAccessLink
{
    public function handle(Request $request, Closure $next): Response
    {
        $link = TradeAccessLink::query()->where('uuid', (string) $request->route('link'))->first();

        if (! $request->hasValidSignature() || $link === null || ! $link->isActive()) {
            return response()->view('tradepool::link.expired', [], 410)->withHeaders($this->privacyHeaders());
        }

        $request->attributes->set('tradeAccessLink', $link);

        $response = $next($request);
        $response->headers->add($this->privacyHeaders());

        return $response;
    }

    /** @return array<string, string> */
    private function privacyHeaders(): array
    {
        return [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ];
    }
}

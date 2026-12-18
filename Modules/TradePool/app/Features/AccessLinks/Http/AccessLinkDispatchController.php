<?php

namespace Modules\TradePool\Features\AccessLinks\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Modules\TradePool\Enums\AccessLinkPurpose;
use Modules\TradePool\Features\PartyConfirmation\Http\PartyLinkController;
use Modules\TradePool\Features\SupplierSelfService\Http\SupplierLinkController;
use Symfony\Component\HttpFoundation\Response;

class AccessLinkDispatchController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->dispatchTo($request, 'show');
    }

    public function store(Request $request): Response
    {
        return $this->dispatchTo($request, 'store');
    }

    private function dispatchTo(Request $request, string $method): Response
    {
        $controller = match ($request->attributes->get('tradeAccessLink')->purpose) {
            AccessLinkPurpose::HEADROOM_UPDATE => SupplierLinkController::class,
            AccessLinkPurpose::MILESTONE_CONFIRM, AccessLinkPurpose::FOLLOWUP_CHECK => PartyLinkController::class,
        };

        return Router::toResponse($request, app()->call([app($controller), $method]));
    }
}

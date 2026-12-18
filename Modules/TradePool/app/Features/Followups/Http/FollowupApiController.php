<?php

namespace Modules\TradePool\Features\Followups\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\TradePool\Concerns\ReadsTabulatorParams;
use Modules\TradePool\Enums\FollowupCheckpoint;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Features\Followups\Http\Resources\FollowupQueueResource;
use Modules\TradePool\Features\Followups\Queries\ListFollowupQueueHandler;
use Modules\TradePool\Features\Followups\Queries\ListFollowupQueueQuery;

class FollowupApiController extends Controller
{
    use ReadsTabulatorParams;

    public function index(Request $request, ListFollowupQueueHandler $handler): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in([...FollowupStatus::values(), 'all'])],
            'checkpoint' => ['nullable', Rule::enum(FollowupCheckpoint::class)],
        ]);
        $p = $this->tabulatorParams($request, 'due_on');

        return $this->tabulatorResponse($handler->handle(new ListFollowupQueueQuery(
            search: $validated['search'] ?? null,
            status: $validated['status'] ?? null,
            checkpoint: $validated['checkpoint'] ?? null,
            page: $p['page'],
            sortField: $p['sortField'],
            sortDir: $request->has('sort.0') ? $p['sortDir'] : 'asc',
            perPage: $p['size'],
        )), FollowupQueueResource::class);
    }
}

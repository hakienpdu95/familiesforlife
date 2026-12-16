<?php

namespace Modules\Event\Features\EventModeration\Queries;

use App\Shared\Contracts\QueryHandlerInterface;
use App\Shared\Contracts\QueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Event\Models\Event;

class ListEventsForAdminHandler implements QueryHandlerInterface
{
    private const SORTABLE = ['title', 'start_date', 'status', 'created_at'];

    public function handle(QueryInterface $query): LengthAwarePaginator
    {
        /** @var ListEventsForAdminQuery $query */
        $sortField = in_array($query->sortField, self::SORTABLE, true) ? $query->sortField : 'created_at';
        $sortDir = $query->sortDir === 'asc' ? 'asc' : 'desc';

        return Event::query()
            ->with(['category:id,name', 'province:province_code,name', 'campaignActivity:id,campaign_id,title,organizer_province_id,organizer_name', 'campaignActivity.campaign:id,year,name_vi', 'campaignActivity.organizerProvince:id,name'])
            ->when($query->search, fn ($q) => $q->where('title', 'like', '%'.$query->search.'%'))
            ->when($query->status, fn ($q) => $q->where('status', $query->status))
            ->when($query->categoryId, fn ($q, $id) => $q->where('category_id', $id))
            ->when($query->provinceCode, fn ($q, $code) => $q->where('province_code', $code))
            ->when($query->from, fn ($q, $d) => $q->whereDate('end_date', '>=', $d))
            ->when($query->to, fn ($q, $d) => $q->whereDate('start_date', '<=', $d))
            ->when($query->campaign === 'none', fn ($q) => $q->whereNull('campaign_activity_id'))
            ->when($query->campaign === 'any', fn ($q) => $q->whereNotNull('campaign_activity_id'))
            ->when(is_numeric($query->campaign), fn ($q) => $q->whereHas('campaignActivity', fn ($a) => $a->where('campaign_id', (int) $query->campaign)))
            ->orderBy($sortField, $sortDir)
            ->orderBy('id')
            ->paginate($query->perPage, ['*'], 'page', $query->page)
            ->withQueryString();
    }
}

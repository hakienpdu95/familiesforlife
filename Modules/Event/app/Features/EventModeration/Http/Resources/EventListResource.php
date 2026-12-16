<?php

namespace Modules\Event\Features\EventModeration\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Event\Enums\EventStatus;

/** Tabulator row cho dashboard/events — xem EventApiController. */
class EventListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category_name' => $this->category?->name,
            'campaign_label' => $this->campaignActivity?->campaign?->name_vi,
            'campaign_year' => $this->campaignActivity?->campaign?->year,
            'activity_title' => $this->campaignActivity?->title,
            'activity_org' => $this->campaignActivity?->organizerLabel(),
            'activity_url' => $this->campaignActivity?->organizer_province_id
                ? route('backend.provinces.activities.index', ['province' => $this->campaignActivity->organizer_province_id, 'campaign' => $this->campaignActivity->campaign_id]).'#activity-'.$this->campaignActivity->id
                : null,
            'province_name' => $this->province?->name,
            'is_running' => $this->start_date && $this->end_date && now()->between($this->start_date->copy()->startOfDay(), $this->end_date->copy()->endOfDay()),

            'start_date' => format_date($this->start_date),
            'end_date' => format_date($this->end_date),

            'status_value' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_badge' => $this->status->badgeClass(),

            // Cùng điều kiện transition đang dùng ở index.blade.php cũ — server chốt lần cuối
            // trong từng Action (canTransitionTo), đây chỉ quyết định HIỂN THỊ nút nào.
            'can_approve' => $user?->can('approve', $this->resource) && $this->status->canTransitionTo(EventStatus::Approved),
            'can_reject' => $user?->can('reject', $this->resource) && $this->status->canTransitionTo(EventStatus::Rejected),
            'can_publish' => $user?->can('publish', $this->resource) && $this->status->canTransitionTo(EventStatus::Published),
            'can_archive' => $user?->can('archive', $this->resource) && $this->status->canTransitionTo(EventStatus::Archived),
            'can_update' => $user?->can('update', $this->resource) ?? false,

            'edit_url' => route('backend.event.edit', $this->resource),
            'approve_url' => route('backend.event.approve', $this->resource),
            'reject_url' => route('backend.event.reject', $this->resource),
            'publish_url' => route('backend.event.publish', $this->resource),
            'archive_url' => route('backend.event.archive', $this->resource),
        ];
    }
}

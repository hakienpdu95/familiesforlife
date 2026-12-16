<?php

namespace Modules\Event\Features\EventModeration\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Event\Enums\EventLocationType;
use Modules\Event\Enums\EventPriceType;
use Modules\Event\Features\EventCategoryManagement\Queries\ListEventCategoriesForAdminHandler;
use Modules\Event\Features\EventCategoryManagement\Queries\ListEventCategoriesForAdminQuery;
use Modules\Event\Features\EventModeration\Actions\ApproveEventAction;
use Modules\Event\Features\EventModeration\Actions\ArchiveEventAction;
use Modules\Event\Features\EventModeration\Actions\CreateEventAction;
use Modules\Event\Features\EventModeration\Actions\NotifyEventApprovalResultAction;
use Modules\Event\Features\EventModeration\Actions\PublishEventAction;
use Modules\Event\Features\EventModeration\Actions\RejectEventAction;
use Modules\Event\Features\EventModeration\Actions\StoreEventPosterAction;
use Modules\Event\Features\EventModeration\Actions\UpdateEventAction;
use Modules\Event\Features\EventModeration\Data\EventData;
use Modules\Event\Models\Event;
use Modules\Heritage\Models\HeritageSite;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\BuildEventPrefillFromActivityAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\BuildCampaignEventCoverageHandler;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\BuildCampaignEventCoverageQuery;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListActivityPickerHandler;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListActivityPickerQuery;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

/**
 * spec/Event_Management_Technical_Specification.md §13 — Phase 1 + Phase 2a (create/update,
 * staff tự nhập, không qua form public — EventPolicy::create()/update(), editor/head/ops) +
 * Phase 2b (approve/reject/publish/archive — EventPolicy dùng role-helper trực tiếp).
 */
class EventAdminController extends Controller
{
    /** Dữ liệu bảng lấy qua EventApiController (Tabulator, remote pagination/sort/filter). */
    public function index(Request $request, ListEventCategoriesForAdminHandler $categoryHandler, BuildCampaignEventCoverageHandler $coverageHandler): View
    {
        $this->authorize('viewAny', Event::class);

        $statusCounts = Event::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $linkedCount = Event::query()->whereNotNull('campaign_activity_id')->count();
        $runningCount = Event::query()->where('status', 'published')->whereDate('start_date', '<=', now())->whereDate('end_date', '>=', now())->count();
        $coverage = $coverageHandler->handle(new BuildCampaignEventCoverageQuery($request->integer('cov') ?: null));
        $categories = $categoryHandler->handle(new ListEventCategoriesForAdminQuery);
        $campaignOptions = ProvinceCampaign::query()->orderByDesc('is_spotlight')->orderByDesc('year')->get(['id', 'year', 'name_vi']);
        $provinces = Province::query()->orderBy('name')->get(['province_code', 'name']);

        return view('event::admin.events.index', compact('statusCounts', 'linkedCount', 'runningCount', 'coverage', 'categories', 'campaignOptions', 'provinces'));
    }

    public function create(Request $request, ListEventCategoriesForAdminHandler $handler, ListActivityPickerHandler $activityHandler, BuildEventPrefillFromActivityAction $prefillAction): View
    {
        $this->authorize('create', Event::class);

        $categories = $handler->handle(new ListEventCategoriesForAdminQuery);
        // spec/Heritage_Technical_Specification.md §8.1 — nguồn dữ liệu picker "Di tích liên quan".
        $heritageSites = HeritageSite::published()->orderBy('name')->get(['id', 'name', 'province_name']);
        $activityOptions = $activityHandler->handle(new ListActivityPickerQuery);
        $activity = $request->integer('activity') ? CampaignActivity::find($request->integer('activity')) : null;
        $prefill = $activity ? $prefillAction->handle($activity) : [];

        return view('event::admin.events.create', compact('categories', 'heritageSites', 'activityOptions', 'prefill'));
    }

    public function store(Request $request, StoreEventPosterAction $storePoster, CreateEventAction $action): RedirectResponse
    {
        $this->authorize('create', Event::class);

        $validated = $this->validated($request, posterRequired: true);
        unset($validated['poster']);
        $poster = $storePoster->handle($request->file('poster'));

        $data = EventData::from([...$validated, ...$poster]);
        $event = $action->handle($data);

        return redirect()->route('backend.event.index')
            ->with('success', __('Sự kiện ":title" đã được tạo, đang chờ duyệt.', ['title' => $event->title]));
    }

    public function edit(Event $event, ListEventCategoriesForAdminHandler $handler, ListActivityPickerHandler $activityHandler): View
    {
        $this->authorize('update', $event);

        $categories = $handler->handle(new ListEventCategoriesForAdminQuery);
        $heritageSites = HeritageSite::published()->orderBy('name')->get(['id', 'name', 'province_name']);
        $activityOptions = $activityHandler->handle(new ListActivityPickerQuery);

        return view('event::admin.events.edit', compact('event', 'categories', 'heritageSites', 'activityOptions'));
    }

    public function update(Request $request, Event $event, StoreEventPosterAction $storePoster, UpdateEventAction $action): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $this->validated($request, posterRequired: false);
        unset($validated['poster']);
        $poster = $request->hasFile('poster')
            ? $storePoster->handle($request->file('poster'))
            : ['poster_path' => null, 'poster_width' => null, 'poster_height' => null, 'poster_size_bytes' => null];

        $data = EventData::from([...$validated, ...$poster]);
        $action->handle($event, $data);

        return redirect()->route('backend.event.index')
            ->with('success', __('Cập nhật sự kiện thành công.'));
    }

    public function approve(Request $request, Event $event, ApproveEventAction $action, NotifyEventApprovalResultAction $notify): RedirectResponse|JsonResponse
    {
        $this->authorize('approve', $event);

        $action->handle($event);
        $notify->handle($event);

        $message = __('Đã duyệt sự kiện ":title" — chờ platform_content_head xuất bản.', ['title' => $event->title]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function reject(Request $request, Event $event, RejectEventAction $action, NotifyEventApprovalResultAction $notify): RedirectResponse|JsonResponse
    {
        $this->authorize('reject', $event);

        $validated = $request->validate([
            'rejected_reason' => ['required', 'string', 'max:255'],
        ]);

        $action->handle($event, $validated['rejected_reason']);
        $notify->handle($event);

        $message = __('Đã từ chối sự kiện ":title".', ['title' => $event->title]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('backend.event.index')->with('success', $message);
    }

    public function publish(Request $request, Event $event, PublishEventAction $action): RedirectResponse|JsonResponse
    {
        $this->authorize('publish', $event);

        // Không báo submitter ở bước này — đã báo khi Approve (spec §11.2), độc giả không có
        // tài khoản để "thấy" thêm 1 thông báo khác khi sự kiện thật sự lên cổng thông tin.
        $action->handle($event);

        $message = __('Đã xuất bản sự kiện ":title".', ['title' => $event->title]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function archive(Request $request, Event $event, ArchiveEventAction $action): RedirectResponse|JsonResponse
    {
        $this->authorize('archive', $event);

        $action->handle($event);

        $message = __('Đã lưu trữ sự kiện ":title".', ['title' => $event->title]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    private function validated(Request $request, bool $posterRequired): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:event_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'short_title' => ['required', 'string', 'max:55'],
            'description' => ['required', 'string', 'not_regex:/(https?:\/\/|www\.)/i'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location_type' => ['required', Rule::enum(EventLocationType::class)],
            'venue_name' => ['required_if:location_type,physical', 'nullable', 'string', 'max:150'],
            'venue_address' => ['required_if:location_type,physical', 'nullable', 'string', 'max:255'],
            'province_code' => ['required_if:location_type,physical', 'nullable', 'string', 'max:2'],
            'ward_code' => ['nullable', 'string', 'max:5'],
            'online_url' => ['required_if:location_type,online', 'nullable', 'url', 'max:500'],
            'website_url' => ['required', 'url', 'max:500'],
            'price_type' => ['required', Rule::enum(EventPriceType::class)],
            'price_amount' => ['required_if:price_type,single', 'nullable', 'numeric', 'min:0'],
            'price_min' => ['required_if:price_type,range', 'nullable', 'numeric', 'min:0'],
            'price_max' => ['required_if:price_type,range', 'nullable', 'numeric', 'min:0', 'gte:price_min'],
            'poster' => [$posterRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'poster_alt' => ['nullable', 'string', 'max:150'],
            'is_featured' => ['boolean'],
            // spec/Heritage_Technical_Specification.md §8.1 — tuỳ chọn.
            'heritage_site_id' => ['nullable', 'integer', 'exists:heritage_sites,id'],
            'campaign_activity_id' => ['nullable', 'integer', 'exists:campaign_activities,id'],
        ]);
    }
}

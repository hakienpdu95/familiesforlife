<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Enums\ActivityFormat;
use Modules\ProvinceShowcase\Enums\CampaignActivityStatus;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\DeleteActivityGroupAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\DeleteCampaignActivityAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\ImportCampaignActivitiesAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\ResolveGroupFieldsAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\SaveActivityGroupAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\SaveCampaignActivityAction;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListActivityCampaignsHandler;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListActivityCampaignsQuery;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListCampaignActivitiesHandler;
use Modules\ProvinceShowcase\Features\CampaignActivities\Queries\ListCampaignActivitiesQuery;
use Modules\ProvinceShowcase\Features\CampaignManagement\Queries\ListProvinceCampaignsHandler;
use Modules\ProvinceShowcase\Features\CampaignManagement\Queries\ListProvinceCampaignsQuery;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\CampaignActivityGroup;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignActivityAdminController extends Controller
{
    public function index(
        Request $request,
        Province $province,
        ListActivityCampaignsHandler $campaignsHandler,
        ListCampaignActivitiesHandler $activitiesHandler,
        ListProvinceCampaignsHandler $provinceCampaigns,
        ResolveGroupFieldsAction $resolveFields,
    ): View {
        $this->authorize('update', $province);

        $province->loadMissing('region');
        $campaignOptions = $campaignsHandler->handle(new ListActivityCampaignsQuery($province->getKey()));
        $selected = $campaignOptions->firstWhere('id', (int) $request->query('campaign'))
            ?? $campaignOptions->firstWhere('is_host', true)
            ?? $campaignOptions->first();
        $campaign = $selected ? ProvinceCampaign::find($selected->id) : null;
        $isHost = $selected?->is_host ?? false;

        $rows = $campaign
            ? $activitiesHandler->handle(new ListCampaignActivitiesQuery($campaign->getKey(), $isHost ? null : $province->getKey()))
            : collect();

        $groups = $campaign ? $this->groups($campaign, $isHost ? null : $province) : collect();
        $groupCounts = $rows->countBy(fn ($r) => $r->group_id ?? 0);
        $groupTree = $this->flattenTree($groups, $groupCounts);
        $fieldsByGroup = $groups->isNotEmpty() ? $resolveFields->handle($groups) : [];

        $provinces = Province::query()->orderBy('name')->get(['id', 'name']);

        return view('provinceshowcase::admin.activities.index', [
            'province' => $province,
            'campaignList' => $provinceCampaigns->handle(new ListProvinceCampaignsQuery($province->getKey())),
            'campaignOptions' => $campaignOptions,
            'campaign' => $campaign,
            'selected' => $selected,
            'isHost' => $isHost,
            'rows' => $rows,
            'groupTree' => $groupTree,
            'fieldsByGroup' => $fieldsByGroup,
            'provinces' => $provinces,
            'organizers' => $rows->groupBy('organizer_key')->map(fn ($g) => (object) ['key' => $g->first()->organizer_key, 'label' => $g->first()->organizer_label ?? __('Chưa gán địa phương'), 'total' => $g->count()])->values(),
            'tags' => $rows->pluck('tags')->flatten()->filter()->countBy()->sortDesc(),
            'stats' => $this->stats($rows),
            'canCreateEvent' => Gate::allows('create', Event::class),
            'statusOptions' => CampaignActivityStatus::options(),
            'precisionOptions' => ActivityDatePrecision::options(),
            'formatOptions' => ActivityFormat::options(),
            'fieldTypes' => CampaignActivityGroup::FIELD_TYPES,
        ]);
    }

    public function store(Request $request, Province $province, SaveCampaignActivityAction $save): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $this->campaignFromRequest($request, $province);
        $data = $this->validatedActivity($request, $province, $campaign);
        $activity = $save->handle($campaign, null, $data);

        return $this->back($province, $campaign, __('Đã thêm hoạt động ":title".', ['title' => $activity->title]), $activity->id);
    }

    public function update(Request $request, Province $province, CampaignActivity $activity, SaveCampaignActivityAction $save): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $activity->campaign;
        $this->ensureActivityAccess($province, $activity, $campaign);
        $data = $this->validatedActivity($request, $province, $campaign);
        $save->handle($campaign, $activity, $data);

        return $this->back($province, $campaign, __('Đã cập nhật hoạt động.'), $activity->id);
    }

    public function destroy(Province $province, CampaignActivity $activity, DeleteCampaignActivityAction $delete): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $activity->campaign;
        $this->ensureActivityAccess($province, $activity, $campaign);
        $delete->handle($activity);

        return $this->back($province, $campaign, __('Đã xoá hoạt động.'));
    }

    public function saveGroup(Request $request, Province $province, SaveActivityGroupAction $save): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $this->campaignFromRequest($request, $province);
        $isHost = (int) $campaign->province_id === (int) $province->getKey();
        $group = $request->filled('group_id')
            ? CampaignActivityGroup::where('campaign_id', $campaign->getKey())->findOrFail((int) $request->input('group_id'))
            : null;

        abort_if($group && ! $isHost && (int) $group->province_id !== (int) $province->getKey(), 403);

        $validated = $request->validateWithBag('group', [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30'],
            'parent_id' => ['nullable', 'integer', Rule::exists('campaign_activity_groups', 'id')->where('campaign_id', $campaign->getKey())->whereNull('deleted_at'), Rule::notIn(array_filter([$group?->getKey()]))],
            'province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'fields' => ['nullable', 'array', 'max:20'],
            'fields.*.label' => ['nullable', 'string', 'max:80'],
            'fields.*.key' => ['nullable', 'string', 'max:40'],
            'fields.*.type' => ['nullable', Rule::in(CampaignActivityGroup::FIELD_TYPES)],
            'fields.*.options' => ['nullable', 'string', 'max:1000'],
            'fields.*.required' => ['nullable', 'boolean'],
        ]);

        if ($group && ! empty($validated['parent_id']) && $this->isDescendant($group, (int) $validated['parent_id'])) {
            return back()->withErrors(['parent_id' => __('Không thể chọn nhóm con làm nhóm cha.')], 'group')->withInput();
        }

        if (! $isHost) {
            $validated['province_id'] = $province->getKey();
        }

        $saved = $save->handle($campaign, $group, $validated);

        return $this->back($province, $campaign, __('Đã lưu nhóm ":name".', ['name' => $saved->name]), null, ['group' => $saved->id]);
    }

    public function destroyGroup(Province $province, CampaignActivityGroup $group, DeleteActivityGroupAction $delete): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $group->campaign;
        $isHost = (int) $campaign->province_id === (int) $province->getKey();
        abort_unless($isHost || (int) $group->province_id === (int) $province->getKey(), 403);
        $delete->handle($group);

        return $this->back($province, $campaign, __('Đã xoá nhóm, các hoạt động được chuyển lên nhóm cha.'));
    }

    public function import(Request $request, Province $province, ImportCampaignActivitiesAction $import): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $this->campaignFromRequest($request, $province);
        $isHost = (int) $campaign->province_id === (int) $province->getKey();

        $validated = $request->validateWithBag('import', [
            'rows' => ['required', 'json'],
            'group_id' => ['nullable', 'integer', Rule::exists('campaign_activity_groups', 'id')->where('campaign_id', $campaign->getKey())],
            'source' => ['nullable', 'string', 'max:120'],
        ]);

        $rows = array_slice(array_filter((array) json_decode($validated['rows'], true), 'is_array'), 0, 500);

        if (! $isHost) {
            $rows = array_map(fn ($r) => ['', ...array_slice(array_values($r), 1)], $rows);
        }

        $count = $import->handle($campaign, $rows, $validated['group_id'] ?? null, $isHost ? null : $province->getKey(), $validated['source'] ?? null);

        return $this->back($province, $campaign, __('Đã nhập :count hoạt động.', ['count' => $count]));
    }

    private function validatedActivity(Request $request, Province $province, ProvinceCampaign $campaign): array
    {
        $isHost = (int) $campaign->province_id === (int) $province->getKey();

        $request->merge([
            'tags' => collect(is_array($request->input('tags')) ? $request->input('tags') : explode(';', (string) $request->input('tags')))
                ->map(fn ($t) => trim((string) $t))->filter()->unique()->values()->all(),
            'is_lunar' => $request->boolean('is_lunar'),
        ]);

        $groupId = $request->integer('group_id') ?: null;
        $groups = $this->groups($campaign, $isHost ? null : $province);
        $fields = $groupId ? (ResolveGroupFieldsAction::make()->handle($groups)[$groupId] ?? []) : [];

        $rules = [
            'group_id' => ['nullable', 'integer', Rule::in($groups->pluck('id')->all())],
            'organizer_province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'organizer_name' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:500'],
            'time_label' => ['nullable', 'string', 'max:160'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'date_precision' => ['nullable', Rule::enum(ActivityDatePrecision::class)],
            'is_lunar' => ['boolean'],
            'venue_text' => ['nullable', 'string', 'max:500'],
            'venue_province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'venue_country' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', Rule::enum(ActivityFormat::class)],
            'host_agency' => ['nullable', 'string', 'max:500'],
            'partner_agencies' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(CampaignActivityStatus::class)],
            'tags' => ['array', 'max:12'],
            'tags.*' => ['string', 'max:40'],
            'extra' => ['nullable', 'array'],
            'source_ref' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        $attributes = [];
        foreach ($fields as $field) {
            $key = 'extra.'.$field['key'];
            $attributes[$key] = $field['label'];
            $rules[$key] = array_merge(
                [$field['required'] ? 'required' : 'nullable'],
                match ($field['type']) {
                    'number' => ['numeric'],
                    'url' => ['url', 'max:500'],
                    'date' => ['date'],
                    'select' => [Rule::in($field['options'])],
                    'textarea' => ['string', 'max:5000'],
                    default => ['string', 'max:500'],
                },
            );
        }

        $validator = validator($request->all(), $rules, [], $attributes);
        $validator->after(function (Validator $v) use ($request, $isHost) {
            if ($isHost && ! $request->filled('organizer_province_id') && ! $request->filled('organizer_name')) {
                $v->errors()->add('organizer_province_id', __('Chọn địa phương hoặc nhập đơn vị tổ chức.'));
            }
        });
        $validated = $validator->validateWithBag('activity');

        $extra = [];
        foreach ($fields as $field) {
            $value = $validated['extra'][$field['key']] ?? null;
            if ($value !== null && $value !== '') {
                $extra[$field['key']] = $field['type'] === 'number' ? $value + 0 : $value;
            }
        }
        $validated['extra_fields'] = $extra ?: null;
        unset($validated['extra']);

        if (! $isHost) {
            $validated['organizer_province_id'] = $province->getKey();
            $validated['organizer_name'] = null;
        } elseif (! empty($validated['organizer_province_id'])) {
            $validated['organizer_name'] = null;
        }

        $validated['tags'] = $validated['tags'] ?: null;

        return $validated;
    }

    private function groups(ProvinceCampaign $campaign, ?Province $restrictTo): Collection
    {
        return CampaignActivityGroup::query()
            ->with('province:id,name')
            ->where('campaign_id', $campaign->getKey())
            ->when($restrictTo, fn ($q) => $q->where(fn ($w) => $w->whereNull('province_id')->orWhere('province_id', $restrictTo->getKey())))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function flattenTree(Collection $groups, Collection $counts): Collection
    {
        $ids = $groups->pluck('id')->all();
        $byParent = $groups->groupBy(fn ($g) => $g->parent_id && in_array($g->parent_id, $ids, true) ? $g->parent_id : 0);
        $out = collect();

        $walk = function (int $parentId, int $depth, array $path) use (&$walk, $byParent, $counts, $out) {
            foreach ($byParent->get($parentId, collect()) as $g) {
                $node = (object) [
                    'id' => $g->id,
                    'parent_id' => $g->parent_id,
                    'code' => $g->code,
                    'name' => $g->name,
                    'label' => $g->label(),
                    'description' => $g->description,
                    'province_id' => $g->province_id,
                    'province_name' => $g->province?->name,
                    'fields' => array_values((array) $g->fields),
                    'depth' => $depth,
                    'path' => [...$path, $g->id],
                    'own' => (int) ($counts[$g->id] ?? 0),
                    'total' => 0,
                ];
                $out->push($node);
                $walk($g->id, $depth + 1, $node->path);
            }
        };
        $walk(0, 0, []);

        foreach ($out as $node) {
            foreach ($node->path as $ancestorId) {
                $out->firstWhere('id', $ancestorId)->total += $node->own;
            }
        }

        return $out;
    }

    private function isDescendant(CampaignActivityGroup $group, int $candidateId): bool
    {
        $cursor = CampaignActivityGroup::find($candidateId);
        $guard = 0;
        while ($cursor && $guard++ < 20) {
            if ((int) $cursor->getKey() === (int) $group->getKey()) {
                return true;
            }
            $cursor = $cursor->parent_id ? CampaignActivityGroup::find($cursor->parent_id) : null;
        }

        return false;
    }

    private function stats(Collection $rows): array
    {
        $total = $rows->count();
        $hosts = $rows->pluck('host_agency')->filter()->countBy()->sortDesc();
        $upcoming = $rows->filter(fn ($r) => $r->days_until !== null && $r->status !== CampaignActivityStatus::Cancelled->value)->sortBy('starts_on');

        return [
            'total' => $total,
            'organizers' => $rows->pluck('organizer_key')->reject(fn ($k) => $k === 'none')->unique()->count(),
            'status' => $rows->countBy('status'),
            'with_event' => $rows->filter(fn ($r) => count($r->events) > 0)->count(),
            'published' => $rows->filter(fn ($r) => $r->ready['event'])->count(),
            'abroad' => $rows->where('is_abroad', true)->count(),
            'away' => $rows->where('is_away', true)->count(),
            'home' => $rows->where('is_home', true)->count(),
            'no_venue' => $rows->where('venue_key', 'none')->count(),
            'lunar' => $rows->where('is_lunar', true)->count(),
            'undated' => $rows->whereNull('starts_on')->count(),
            'tentative' => $rows->where('is_tentative', true)->count(),
            'exact' => $rows->filter(fn ($r) => $r->ready['date'])->count(),
            'with_venue' => $rows->filter(fn ($r) => $r->ready['venue'])->count(),
            'readiness' => $total ? (int) round($rows->sum('ready_score') / ($total * 3) * 100) : 0,
            'buckets' => $rows->countBy('bucket'),
            'next' => $upcoming->take(3)->values(),
            'upcoming' => $upcoming->count(),
            'hosts' => $hosts,
            'main_host' => $hosts->isNotEmpty() && $hosts->first() >= 2 ? $hosts->keys()->first() : null,
            'venues' => $rows->groupBy('venue_key')->map(fn ($g, $k) => (object) [
                'key' => $k,
                'label' => $k === 'none' ? __('Chưa rõ địa điểm') : ($g->first()->venue_label ?? $k),
                'abroad' => $g->first()->is_abroad,
                'total' => $g->count(),
            ])->sortByDesc('total')->values(),
        ];
    }

    public function bulk(Request $request, Province $province): RedirectResponse
    {
        $this->authorize('update', $province);
        $campaign = $this->campaignFromRequest($request, $province);
        $isHost = (int) $campaign->province_id === (int) $province->getKey();
        $groups = $this->groups($campaign, $isHost ? null : $province);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['status', 'group'])],
            'status' => ['required_if:action,status', 'nullable', Rule::enum(CampaignActivityStatus::class)],
            'group_id' => ['nullable', 'integer', Rule::in($groups->pluck('id')->all())],
        ]);

        $activities = CampaignActivity::query()
            ->where('campaign_id', $campaign->getKey())
            ->whereIn('id', $validated['ids'])
            ->when(! $isHost, fn ($q) => $q->where('organizer_province_id', $province->getKey()))
            ->get();

        $attributes = $validated['action'] === 'status'
            ? ['status' => $validated['status']]
            : ['group_id' => $validated['group_id'] ?? null];

        $activities->each(fn (CampaignActivity $a) => $a->update($attributes));

        return $this->back($province, $campaign, __('Đã cập nhật :count hoạt động.', ['count' => $activities->count()]));
    }

    public function export(Request $request, Province $province, ListActivityCampaignsHandler $campaignsHandler, ListCampaignActivitiesHandler $activitiesHandler): StreamedResponse
    {
        $this->authorize('update', $province);
        $campaign = $this->campaignFromRequest($request->merge(['campaign_id' => $request->query('campaign')]), $province);
        $isHost = (int) $campaign->province_id === (int) $province->getKey();
        $rows = $activitiesHandler->handle(new ListCampaignActivitiesQuery($campaign->getKey(), $isHost ? null : $province->getKey()));
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter();
        if ($ids->isNotEmpty()) {
            $rows = $rows->whereIn('id', $ids->all());
        }
        $groups = $this->groups($campaign, null)->keyBy('id');
        $filename = 'hoat-dong-'.Str::slug($campaign->name_vi).'-'.($isHost ? 'toan-bo' : $province->slug).'.csv';

        return response()->streamDownload(function () use ($rows, $groups) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, escape: '', fields: [__('Nhóm'), __('Địa phương tổ chức'), __('Hoạt động'), __('Thời gian'), __('Từ ngày'), __('Đến ngày'), __('Địa điểm'), __('Quốc gia'), __('Cơ quan chủ trì'), __('Cơ quan phối hợp'), __('Trạng thái'), __('Loại hình'), __('Sự kiện công khai'), __('Nguồn')]);
            foreach ($rows as $r) {
                fputcsv($out, escape: '', fields: [
                    $r->group_id ? $groups->get($r->group_id)?->label() : '',
                    $r->organizer_label,
                    $r->title,
                    $r->time_text,
                    $r->starts_on,
                    $r->ends_on,
                    $r->venue_text,
                    $r->venue_country,
                    $r->host_agency,
                    $r->partner_agencies,
                    $r->status_label,
                    implode('; ', $r->tags),
                    collect($r->events)->pluck('status_label')->implode('; '),
                    $r->source_ref,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function campaignFromRequest(Request $request, Province $province): ProvinceCampaign
    {
        $campaign = ProvinceCampaign::findOrFail($request->integer('campaign_id'));
        $allowed = app(ListActivityCampaignsHandler::class)->handle(new ListActivityCampaignsQuery($province->getKey()))->pluck('id');
        abort_unless($allowed->contains($campaign->getKey()), 403);

        return $campaign;
    }

    private function ensureActivityAccess(Province $province, CampaignActivity $activity, ProvinceCampaign $campaign): void
    {
        abort_unless(
            (int) $campaign->province_id === (int) $province->getKey() || (int) $activity->organizer_province_id === (int) $province->getKey(),
            403,
        );
    }

    private function back(Province $province, ProvinceCampaign $campaign, string $message, ?int $highlight = null, array $query = []): RedirectResponse
    {
        $url = route('backend.provinces.activities.index', ['province' => $province, 'campaign' => $campaign->getKey(), ...$query]);

        return redirect()->to($url.($highlight ? '#activity-'.$highlight : ''))
            ->with('success', $message)
            ->with('highlight', $highlight);
    }
}

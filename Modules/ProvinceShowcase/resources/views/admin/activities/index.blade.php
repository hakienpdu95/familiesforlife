@extends('layouts.backend')
@section('title', __('Hoạt động hưởng ứng — :province', ['province' => $province->name]))

@section('content')
@php
    $monthLabels = collect(range(1, 12))->mapWithKeys(fn ($m) => ['m'.$m => __('T:m', ['m' => $m])]);
    $extraBuckets = [
        'q1' => __('Quý I'), 'q2' => __('Quý II'), 'q3' => __('Quý III'), 'q4' => __('Quý IV'),
        'year' => __('Cả năm'), 'unknown' => __('Âm lịch / chưa rõ'),
    ];
    $bucketLabels = $monthLabels->map(fn ($l, $k) => __('Tháng :m', ['m' => substr($k, 1)]))->merge($extraBuckets);
    $buckets = $stats['buckets'] ?? collect();
    $maxBucket = max(1, (int) $monthLabels->keys()->map(fn ($k) => $buckets[$k] ?? 0)->max());
    $statusMap = collect($statusOptions)->keyBy('value');
    $byOrganizer = $rows->groupBy('organizer_key');
    $byBucket = $rows->groupBy('bucket')->sortBy(fn ($g, $k) => array_search($k, [...$monthLabels->keys()->all(), ...array_keys($extraBuckets)]));
    $groupLabels = $groupTree->keyBy('id');
    $reopen = null;
    if ($errors->activity->any()) {
        $reopen = ['type' => 'activity', 'data' => [...old(), 'id' => old('activity_id') ? (int) old('activity_id') : null, 'extra' => old('extra', [])]];
    } elseif ($errors->group->any()) {
        $reopen = ['type' => 'group', 'data' => [...old(), 'group_id' => old('group_id')]];
    } elseif ($errors->import->any()) {
        $reopen = ['type' => 'import'];
    }
    $hostLabel = $selected ? ($isHost ? __('Tỉnh chủ trì') : __('Hưởng ứng chiến dịch của :host', ['host' => $selected->host_name])) : null;
    $total = max(1, $stats['total'] ?? 0);
    $statusColors = ['done' => 'bg-success', 'confirmed' => 'bg-info', 'planned' => 'bg-base-content/30', 'postponed' => 'bg-warning', 'cancelled' => 'bg-error'];
    $mainHost = $stats['main_host'] ?? null;
    $timeline = $rows->filter(fn ($r) => $r->bar)->sortBy([['starts_on', 'asc'], ['ends_on', 'asc']])->values();
    $undated = $rows->reject(fn ($r) => $r->bar)->values();
@endphp

<div x-data="campaignActivitiesPage({{ Js::from([
        'rows' => $rows->values(),
        'groups' => $groupTree->values(),
        'fieldsByGroup' => (object) $fieldsByGroup,
        'isHost' => $isHost,
        'provinceId' => $province->getKey(),
        'provinces' => $provinces,
        'tags' => $tags->keys()->values(),
        'reopen' => $reopen,
        'highlight' => session('highlight'),
        'routes' => [
            'store' => route('backend.provinces.activities.store', $province),
            'update' => route('backend.provinces.activities.update', ['province' => $province, 'activity' => '__ID__']),
            'destroy' => route('backend.provinces.activities.destroy', ['province' => $province, 'activity' => '__ID__']),
            'groupDestroy' => route('backend.provinces.activities.groups.destroy', ['province' => $province, 'group' => '__ID__']),
            'eventCreate' => route('backend.event.create', ['activity' => '__ID__']),
            'export' => $campaign ? route('backend.provinces.activities.export', ['province' => $province, 'campaign' => $campaign->id]) : '',
        ],
        'labels' => ['q' => __('Từ khoá'), 'status' => __('Trạng thái'), 'tag' => __('Loại hình'), 'organizer' => __('Địa phương'), 'venue' => __('Địa điểm'), 'host' => __('Chủ trì'), 'missing' => __('Còn thiếu'), 'group' => __('Nhóm'), 'bucket' => __('Bắt đầu'), 'period' => __('Diễn ra trong')],
        'facetLabels' => [
            'status' => collect($statusOptions)->pluck('text', 'value'),
            'organizer' => $organizers->pluck('label', 'key'),
            'venue' => ($stats['venues'] ?? collect())->pluck('label', 'key'),
            'missing' => ['date' => __('ngày cụ thể'), 'venue' => __('địa điểm'), 'event' => __('sự kiện công khai')],
            'group' => $groupTree->pluck('label', 'id')->put(-1, __('Chưa phân nhóm')),
            'bucket' => $bucketLabels,
        ],
        'picker' => $campaignOptions->map(fn ($c) => [
            'value' => route('backend.provinces.activities.index', ['province' => $province, 'campaign' => $c->id]),
            'year' => $c->year,
            'name' => $c->name,
            'host' => $c->host_name,
            'spotlight' => $c->is_spotlight,
            'meta' => $c->is_host
                ? __('Chủ trì · :total hoạt động', ['total' => $c->total])
                : __(':host chủ trì · :mine hoạt động của tỉnh', ['host' => $c->host_name, 'mine' => $c->mine]),
        ])->values(),
        'pickerCurrent' => $campaign ? route('backend.provinces.activities.index', ['province' => $province, 'campaign' => $campaign->id]) : null,
     ]) }})">

    @foreach(['success','error'] as $type)
        @if(session($type))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition.opacity.duration.500ms
             class="alert alert-{{ $type }} alert-soft mb-4 text-sm">
            <span>{{ session($type) }}</span>
            <button type="button" @click="show = false" class="btn btn-ghost btn-xs ml-auto">✕</button>
        </div>
        @endif
    @endforeach

    @include('provinceshowcase::admin.partials.province-hub', ['active' => 'activities'])

    @if(! $campaign)
    <div class="card border border-dashed border-base-300 bg-base-100">
        <div class="card-body items-center py-14 text-center">
            <p class="text-lg font-semibold">{{ __('Chưa có chiến dịch nào để gắn hoạt động') }}</p>
            <p class="max-w-md text-sm text-base-content/60">{{ __('Hoạt động hưởng ứng luôn thuộc một chiến dịch. Tạo chiến dịch cho tỉnh này, hoặc chỉ định tâm điểm đăng nhập cho chiến dịch của tỉnh chủ trì để các địa phương khác ghi nhận hoạt động.') }}</p>
            <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'new' => 1]) }}" class="btn btn-primary btn-sm mt-2">+ {{ __('Tạo chiến dịch') }}</a>
        </div>
    </div>
    @else

    <div class="card mb-4 border border-base-200 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center gap-3 p-3">
            <div class="w-full sm:w-80">
                <select x-ref="campaignPicker" aria-label="{{ __('Chọn chiến dịch') }}"></select>
            </div>
            <div class="flex min-w-0 flex-col leading-tight">
                <span class="badge badge-sm {{ $isHost ? 'badge-primary' : 'badge-info badge-soft' }}">{{ $hostLabel }}</span>
                <span class="mt-1 text-xs text-base-content/50">
                    @if($campaign->starts_on){{ format_date($campaign->starts_on) }} – {{ format_date($campaign->ends_on) }} · @endif
                    @if($isHost)
                        <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $campaign->id]) }}" class="link link-hover">{{ __('Nhận diện chiến dịch') }} →</a>
                    @else
                        {{ __(':total hoạt động toàn chiến dịch', ['total' => $selected->total]) }}
                    @endif
                </span>
            </div>
            <div class="ml-auto flex flex-wrap gap-2">
                <div class="dropdown dropdown-end">
                    <button type="button" tabindex="0" class="btn btn-ghost btn-sm gap-1">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        {{ __('Dữ liệu') }}
                    </button>
                    <ul tabindex="0" class="menu dropdown-content z-30 mt-1 w-60 rounded-box border border-base-200 bg-base-100 p-1 shadow-lg">
                        <li><button type="button" @click="importOpen = true">{{ __('Nhập từ bảng tính') }}</button></li>
                        <li><a :href="exportUrl(false)">{{ __('Xuất CSV (đang lọc)') }}</a></li>
                        <li><a href="{{ route('backend.provinces.activities.export', ['province' => $province, 'campaign' => $campaign->id]) }}">{{ __('Xuất CSV (tất cả)') }}</a></li>
                    </ul>
                </div>
                <button type="button" class="btn btn-outline btn-sm" @click="openGroup()">+ {{ __('Nhóm chương trình') }}</button>
                <button type="button" class="btn btn-primary btn-sm" @click="openForm({ group_id: filter.group > 0 ? filter.group : '' })">+ {{ __('Hoạt động') }}</button>
            </div>
        </div>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-box border border-base-200 bg-base-100 p-4">
            <div class="flex items-start justify-between">
                <p class="text-xs font-medium text-base-content/50">{{ $isHost ? __('Tổng hoạt động') : __('Hoạt động của tỉnh') }}</p>
                @if($isHost)<span class="badge badge-ghost badge-sm">{{ __(':count địa phương', ['count' => $stats['organizers']]) }}</span>@endif
            </div>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $stats['total'] }}</p>
            @php $domestic = $stats['total'] - $stats['abroad'] - $stats['no_venue']; @endphp
            <div class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-base-200">
                <span class="bg-primary" style="width: {{ round($domestic / $total * 100, 2) }}%"></span>
                <span class="bg-secondary" style="width: {{ round($stats['abroad'] / $total * 100, 2) }}%"></span>
            </div>
            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-base-content/60">
                <span><span class="inline-block size-2 rounded-full bg-primary"></span> {{ __('Trong nước') }} <b class="tabular-nums">{{ $domestic }}</b></span>
                <span><span class="inline-block size-2 rounded-full bg-secondary"></span> {{ __('Nước ngoài') }} <b class="tabular-nums">{{ $stats['abroad'] }}</b></span>
                @if($stats['no_venue'])<span><span class="inline-block size-2 rounded-full bg-base-300"></span> {{ __('Chưa rõ') }} <b class="tabular-nums">{{ $stats['no_venue'] }}</b></span>@endif
            </div>
        </div>

        <div class="rounded-box border border-base-200 bg-base-100 p-4">
            <div class="flex items-start justify-between">
                <p class="text-xs font-medium text-base-content/50">{{ __('Sắp diễn ra') }}</p>
                <span class="badge badge-ghost badge-sm">{{ __(':count chưa diễn ra', ['count' => $stats['upcoming']]) }}</span>
            </div>
            @forelse($stats['next']->take(2) as $i => $n)
            <button type="button" class="mt-2 flex w-full items-start gap-3 text-left {{ $i ? 'border-t border-base-200 pt-2' : '' }}" @click="openForm({{ $n->id }})">
                <span class="flex w-12 shrink-0 flex-col items-center rounded-lg {{ $i ? 'bg-base-200' : 'bg-primary text-primary-content' }} py-1 leading-none">
                    <span class="text-[0.6rem] uppercase opacity-80">{{ __('còn') }}</span>
                    <span class="text-lg font-bold tabular-nums">{{ $n->days_until }}</span>
                    <span class="text-[0.6rem] opacity-80">{{ __('ngày') }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="line-clamp-2 text-sm font-medium leading-snug">{{ $n->title }}</span>
                    <span class="block text-xs text-base-content/50">{{ $n->time_text }}@if($isHost) · {{ $n->organizer_label }}@endif</span>
                </span>
            </button>
            @empty
            <p class="mt-3 text-sm text-base-content/50">{{ __('Không còn hoạt động nào có ngày sắp tới.') }}</p>
            @endforelse
        </div>

        <div class="rounded-box border border-base-200 bg-base-100 p-4">
            <div class="flex items-start justify-between">
                <p class="text-xs font-medium text-base-content/50">{{ __('Mức sẵn sàng công bố') }}</p>
                <div class="radial-progress shrink-0 text-[0.65rem] font-bold {{ $stats['readiness'] >= 70 ? 'text-success' : ($stats['readiness'] >= 35 ? 'text-warning' : 'text-error') }}" style="--value:{{ max(2, $stats['readiness']) }}; --size:2.6rem; --thickness:4px" role="progressbar" aria-valuenow="{{ $stats['readiness'] }}">{{ $stats['readiness'] }}%</div>
            </div>
            <div class="-mt-1 space-y-1.5 text-xs">
                @foreach(['date' => [__('Có ngày cụ thể'), $stats['exact']], 'venue' => [__('Rõ địa điểm'), $stats['with_venue']], 'event' => [__('Đã đăng sự kiện'), $stats['published']]] as $key => [$label, $done])
                <button type="button" class="grid w-full grid-cols-[6.5rem_1fr_auto] items-center gap-2 rounded px-1 text-left hover:bg-base-200" :class="filter.missing === '{{ $key }}' && 'bg-warning/15'" @click="toggle('missing', '{{ $key }}')" title="{{ __('Lọc hoạt động còn thiếu') }}">
                    <span class="truncate text-base-content/70">{{ $label }}</span>
                    <span class="h-1.5 overflow-hidden rounded-full bg-base-200"><span class="block h-full {{ $done === $stats['total'] ? 'bg-success' : 'bg-primary/70' }}" style="width: {{ round($done / $total * 100) }}%"></span></span>
                    <span class="tabular-nums text-base-content/60">{{ $done }}/{{ $stats['total'] }}</span>
                </button>
                @endforeach
            </div>
        </div>

        <div class="rounded-box border border-base-200 bg-base-100 p-4">
            <p class="text-xs font-medium text-base-content/50">{{ __('Tiến độ triển khai') }}</p>
            <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-base-200">
                @foreach($statusColors as $st => $cls)
                    @if(($stats['status'][$st] ?? 0) > 0)
                    <span class="{{ $cls }}" style="width: {{ round(($stats['status'][$st] / $total) * 100, 2) }}%" title="{{ $statusMap[$st]['text'] }}: {{ $stats['status'][$st] }}"></span>
                    @endif
                @endforeach
            </div>
            <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                @foreach($statusOptions as $opt)
                <button type="button" class="flex items-center gap-1.5 rounded px-1 text-left hover:bg-base-200 {{ ($stats['status'][$opt['value']] ?? 0) ? '' : 'opacity-40' }}" :class="filter.status === @js($opt['value']) && 'bg-primary/10 font-semibold text-primary'" @click="toggle('status', @js($opt['value']))">
                    <span class="size-2 shrink-0 rounded-full {{ $statusColors[$opt['value']] }}"></span>
                    <span class="flex-1 truncate">{{ $opt['text'] }}</span>
                    <span class="tabular-nums">{{ $stats['status'][$opt['value']] ?? 0 }}</span>
                </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-4 border border-base-200 bg-base-100 shadow-sm" x-data="{ open: true }">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-base-200 px-4 py-2.5">
            <h2 class="text-sm font-semibold">{{ __('Lộ trình :year', ['year' => $campaign->year]) }}</h2>
            <div class="flex flex-wrap gap-3 text-xs text-base-content/60">
                @foreach($statusColors as $st => $cls)<span class="flex items-center gap-1"><span class="h-2 w-3 rounded-sm {{ $cls }}"></span>{{ $statusMap[$st]['text'] }}</span>@endforeach
                <span class="flex items-center gap-1"><span class="h-2 w-3 rounded-sm bg-base-content/25 [background-image:repeating-linear-gradient(45deg,transparent_0_3px,rgb(255_255_255/.6)_3px_5px)]"></span>{{ __('Dự kiến / khoảng thời gian') }}</span>
            </div>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" x-show="filter.bucket" x-cloak class="btn btn-ghost btn-xs" @click="filter.bucket = ''">{{ __('Bỏ lọc tháng') }} ✕</button>
                <button type="button" class="btn btn-ghost btn-xs" @click="open = !open" x-text="open ? @js(__('Thu gọn')) : @js(__('Mở rộng'))"></button>
            </div>
        </div>
        <div x-show="open" x-collapse class="overflow-x-auto">
            <div class="min-w-[760px]">
                <div class="grid grid-cols-[15rem_1fr] border-b border-base-200 text-[0.65rem] text-base-content/50">
                    <div class="px-4 py-1.5">{{ __('Hoạt động') }} <span class="tabular-nums" x-text="'(' + visibleCount + ')'"></span></div>
                    <div class="grid grid-cols-12">
                        @foreach($monthLabels as $key => $label)
                        @php $n = (int) ($buckets[$key] ?? 0); @endphp
                        <button type="button" class="border-l border-base-200 py-1.5 text-center hover:bg-base-200 {{ $n ? '' : 'cursor-default' }}" :class="filter.bucket === '{{ $key }}' && 'bg-primary/10 font-bold text-primary'" @click="{{ $n ? "toggle('bucket', '".$key."')" : '' }}" title="{{ __(':n hoạt động bắt đầu trong :m', ['n' => $n, 'm' => $bucketLabels[$key]]) }}">
                            {{ $label }}@if($n)<span class="ml-0.5 rounded bg-base-200 px-1 tabular-nums">{{ $n }}</span>@endif
                        </button>
                        @endforeach
                    </div>
                </div>
                <div class="max-h-[22rem] overflow-y-auto">
                    @foreach($timeline as $r)
                    <div x-show="shows({{ $r->id }})" class="group grid cursor-pointer grid-cols-[15rem_1fr] items-center hover:bg-base-200/50" @click="openForm({{ $r->id }})">
                        <div class="min-w-0 px-4 py-1">
                            <p class="truncate text-xs font-medium" title="{{ $r->title }}">{{ $r->title }}</p>
                            @if($isHost)<p class="truncate text-[0.65rem] text-base-content/45">{{ $r->organizer_label }}</p>@endif
                        </div>
                        <div class="relative h-7 bg-[linear-gradient(to_right,var(--color-base-200)_1px,transparent_1px)] bg-[length:calc(100%/12)_100%]">
                            @php
                                $barCls = $statusColors[$r->status] ?? 'bg-base-content/30';
                                $fuzzy = $r->date_precision !== 'day' || $r->is_tentative;
                            @endphp
                            <span class="absolute top-1.5 h-4 rounded {{ $barCls }} {{ $fuzzy ? '[background-image:repeating-linear-gradient(45deg,transparent_0_4px,rgb(255_255_255/.45)_4px_7px)]' : '' }} {{ $r->status === 'cancelled' ? 'opacity-50' : '' }} shadow-sm ring-1 ring-black/5 transition group-hover:ring-2 group-hover:ring-primary/40"
                                  style="left: {{ $r->bar['left'] }}%; width: {{ $r->bar['width'] }}%"
                                  title="{{ $r->title }} — {{ $r->time_text }}"></span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($undated->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 border-t border-base-200 px-4 py-2">
                    <span class="text-xs font-medium text-base-content/60">{{ __('Chưa quy đổi được thời gian') }} ({{ $undated->count() }}):</span>
                    @foreach($undated as $r)
                    <button type="button" x-show="shows({{ $r->id }})" class="badge badge-sm gap-1 {{ $r->is_lunar ? 'badge-warning badge-soft' : 'badge-ghost' }}" @click="openForm({{ $r->id }})" title="{{ $r->title }}">
                        <span class="max-w-52 truncate">{{ $r->title }}</span><span class="opacity-60">· {{ $r->time_text }}</span>
                    </button>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="order-last min-w-0 space-y-4 lg:order-none">
            <div class="card border border-base-200 bg-base-100 shadow-sm">
                <div class="flex items-center justify-between px-4 pt-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Khuôn khổ chương trình') }}</h2>
                    <button type="button" class="btn btn-ghost btn-xs" @click="openGroup()" title="{{ __('Thêm nhóm') }}">+</button>
                </div>
                <div class="space-y-0.5 p-2 text-sm">
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left hover:bg-base-200" :class="filter.group === 0 && 'bg-primary/10 font-semibold text-primary'" @click="filter.group = 0">
                        <span class="min-w-0 flex-1 truncate">{{ __('Tất cả') }}</span><span class="text-xs tabular-nums text-base-content/50">{{ $stats['total'] }}</span>
                    </button>
                    @foreach($groupTree as $g)
                    <div class="group/item flex w-full items-center gap-1 rounded-lg pr-1 hover:bg-base-200" :class="filter.group === {{ $g->id }} && 'bg-primary/10 text-primary'" style="padding-left: {{ 0.625 + $g->depth * 0.875 }}rem">
                        <button type="button" class="flex min-w-0 flex-1 items-start gap-1.5 py-1.5 text-left" @click="toggle('group', {{ $g->id }})" title="{{ $g->name }}{{ $g->description ? ' — '.$g->description : '' }}">
                            @if($g->code)<span class="mt-0.5 shrink-0 font-mono text-[0.65rem] text-base-content/50">{{ $g->code }}</span>@endif
                            <span class="min-w-0 flex-1 leading-snug" :class="filter.group === {{ $g->id }} && 'font-semibold'">{{ $g->name }}</span>
                        </button>
                        @if($g->province_name)<span class="badge badge-info badge-soft badge-xs shrink-0" title="{{ __('Chương trình riêng của :p', ['p' => $g->province_name]) }}">{{ \Illuminate\Support\Str::limit(str_replace(['Thành phố ', 'Tỉnh '], '', $g->province_name), 10, '') }}</span>@endif
                        @if(count($g->fields))<span class="shrink-0 text-[0.6rem] text-base-content/40" title="{{ __('Trường riêng') }}: {{ collect($g->fields)->pluck('label')->implode(', ') }}">+{{ count($g->fields) }}</span>@endif
                        <span class="shrink-0 text-xs tabular-nums text-base-content/50">{{ $g->total }}</span>
                        <button type="button" x-show="canEditGroup({{ Js::from(['province_id' => $g->province_id]) }})" class="btn btn-ghost btn-xs btn-square shrink-0 opacity-0 group-hover/item:opacity-100 focus:opacity-100" @click="openGroup({{ $g->id }})" title="{{ __('Sửa nhóm') }}">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.2 5.2l3.6 3.6M4 20h4L18.5 9.5a2.5 2.5 0 00-3.6-3.6L4 16.4V20z"/></svg>
                        </button>
                    </div>
                    @endforeach
                    @if(($ungrouped = $rows->whereNull('group_id')->count()) > 0)
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left hover:bg-base-200" :class="filter.group === -1 && 'bg-primary/10 text-primary'" @click="toggle('group', -1)">
                        <span class="min-w-0 flex-1 truncate italic">{{ __('Chưa phân nhóm') }}</span><span class="text-xs tabular-nums text-base-content/50">{{ $ungrouped }}</span>
                    </button>
                    @endif
                </div>
                @if($groupTree->isEmpty())
                <p class="px-4 pb-4 text-xs text-base-content/50">{{ __('Nhóm giúp chia hoạt động theo phụ lục, chương trình riêng của từng địa phương; mỗi nhóm có thể khai báo thêm trường dữ liệu riêng.') }}</p>
                @endif
            </div>

            @foreach(array_filter([
                'organizer' => $isHost && $organizers->count() > 1 ? [__('Địa phương tổ chức'), $organizers->map(fn ($o) => (object) ['key' => $o->key, 'label' => $o->label, 'total' => $o->total, 'badge' => null])] : null,
                'venue' => $stats['venues']->count() > 1 ? [__('Phạm vi địa điểm'), $stats['venues']->map(fn ($v) => (object) ['key' => $v->key, 'label' => $v->label, 'total' => $v->total, 'badge' => $v->abroad ? __('Nước ngoài') : null])] : null,
                'host' => $stats['hosts']->count() > 1 ? [__('Cơ quan chủ trì'), $stats['hosts']->map(fn ($n, $h) => (object) ['key' => $h, 'label' => $h, 'total' => $n, 'badge' => $h === $mainHost ? __('Đầu mối chính') : null])->values()] : null,
            ]) as $facet => [$facetTitle, $items])
            @php $facetMax = max(1, $items->max('total')); @endphp
            <div class="card border border-base-200 bg-base-100 shadow-sm" x-data="{ more: false }">
                <h2 class="px-4 pt-3 text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ $facetTitle }}</h2>
                <div class="space-y-0.5 p-2 text-sm">
                    @foreach($items as $i => $o)
                    <button type="button" @if($i >= 6) x-show="more" x-cloak @endif class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left hover:bg-base-200" :class="filter.{{ $facet }} === @js($o->key) && 'bg-primary/10 font-semibold text-primary'" @click="toggle('{{ $facet }}', @js($o->key))" title="{{ $o->label }}">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate {{ $o->key === 'none' ? 'italic text-base-content/50' : '' }}">{{ $o->label }}</span>
                            @if($o->badge)<span class="badge badge-xs {{ $facet === 'venue' ? 'badge-secondary badge-soft' : 'badge-primary badge-soft' }}">{{ $o->badge }}</span>@endif
                        </span>
                        <span class="h-1.5 w-10 shrink-0 overflow-hidden rounded-full bg-base-200"><span class="block h-full bg-primary/60" style="width: {{ round($o->total / $facetMax * 100) }}%"></span></span>
                        <span class="w-5 shrink-0 text-right text-xs tabular-nums text-base-content/60">{{ $o->total }}</span>
                    </button>
                    @endforeach
                    @if($items->count() > 6)
                    <button type="button" class="btn btn-ghost btn-xs w-full" @click="more = !more" x-text="more ? @js(__('Thu gọn')) : @js(__('Xem thêm :n', ['n' => $items->count() - 6]))"></button>
                    @endif
                </div>
            </div>
            @endforeach
        </aside>

        <section class="card min-w-0 border border-base-200 bg-base-100 shadow-sm">
            <div class="flex flex-wrap items-center gap-2 border-b border-base-200 p-3">
                <label class="input input-sm w-full sm:w-64">
                    <svg class="size-4 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.3-4.3M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                    <input type="search" x-model.debounce.200ms="filter.q" placeholder="{{ __('Tìm hoạt động, địa điểm, cơ quan…') }}">
                </label>
                @if($isHost)
                <div class="w-full sm:w-48">
                    <select x-ref="filterOrganizer" placeholder="{{ __('Địa phương') }}">
                        <option value="">{{ __('Mọi địa phương') }}</option>
                        @foreach($organizers as $o)<option value="{{ $o->key }}">{{ $o->label }} ({{ $o->total }})</option>@endforeach
                    </select>
                </div>
                @endif
                <select class="select select-sm w-auto" x-model="filter.status" aria-label="{{ __('Trạng thái') }}">
                    <option value="">{{ __('Mọi trạng thái') }}</option>
                    @foreach($statusOptions as $opt)<option value="{{ $opt['value'] }}">{{ $opt['text'] }}</option>@endforeach
                </select>
                @if($tags->isNotEmpty())
                <select class="select select-sm w-auto" x-model="filter.tag" aria-label="{{ __('Loại hình') }}">
                    <option value="">{{ __('Mọi loại hình') }}</option>
                    @foreach($tags as $tag => $n)<option value="{{ $tag }}">{{ $tag }} ({{ $n }})</option>@endforeach
                </select>
                @endif
                <div class="ml-auto flex items-center gap-2">
                    <span class="text-xs text-base-content/50"><span class="font-semibold tabular-nums" x-text="visibleCount">{{ $rows->count() }}</span>/{{ $rows->count() }}</span>
                    <div class="join" role="group" aria-label="{{ __('Nhóm theo') }}">
                        <button type="button" class="btn btn-xs join-item" :class="groupBy === 'organizer' ? 'btn-primary' : 'btn-ghost'" @click="groupBy = 'organizer'">{{ $isHost ? __('Địa phương') : __('Danh sách') }}</button>
                        <button type="button" class="btn btn-xs join-item" :class="groupBy === 'month' ? 'btn-primary' : 'btn-ghost'" @click="groupBy = 'month'">{{ __('Thời gian') }}</button>
                    </div>
                </div>
            </div>

            <div x-show="filtered" x-cloak class="flex flex-wrap items-center gap-1.5 border-b border-base-200 bg-base-200/40 px-3 py-2 text-xs">
                <span class="text-base-content/50">{{ __('Đang lọc:') }}</span>
                <template x-for="chip in chips" :key="chip.key">
                    <button type="button" class="badge badge-sm badge-primary badge-soft gap-1" @click="clearFilter(chip.key)"><span x-text="chip.label"></span> ✕</button>
                </template>
                <button type="button" class="link link-hover ml-1 text-base-content/60" @click="reset()">{{ __('Xoá tất cả') }}</button>
            </div>

            <form method="POST" action="{{ route('backend.provinces.activities.bulk', $province) }}" x-show="selected.length" x-cloak
                  class="sticky top-0 z-20 flex flex-wrap items-center gap-2 border-b border-primary/30 bg-primary/5 px-3 py-2 text-sm">
                @csrf
                <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <span class="font-semibold"><span x-text="selected.length"></span> {{ __('đã chọn') }}</span>
                <input type="hidden" name="action" :value="bulkAction">
                <select name="status" class="select select-xs w-auto" x-model="bulkStatus" @change="bulkAction = 'status'">
                    <option value="">{{ __('Đổi trạng thái…') }}</option>
                    @foreach($statusOptions as $opt)<option value="{{ $opt['value'] }}">{{ $opt['text'] }}</option>@endforeach
                </select>
                <select name="group_id" class="select select-xs w-auto" x-model="bulkGroup" @change="bulkAction = 'group'">
                    <option value="">{{ __('Chuyển nhóm…') }}</option>
                    @foreach($groupTree as $g)<option value="{{ $g->id }}">{{ str_repeat('— ', $g->depth) }}{{ $g->label }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-xs" :disabled="!(bulkAction === 'status' ? bulkStatus : bulkGroup)">{{ __('Áp dụng') }}</button>
                <a :href="exportUrl(true)" class="btn btn-ghost btn-xs">{{ __('Xuất CSV') }}</a>
                <button type="button" class="btn btn-ghost btn-xs ml-auto" @click="selected = []">{{ __('Bỏ chọn') }}</button>
            </form>

            <div class="overflow-x-auto">
                <table class="table table-sm">
                    <thead>
                        <tr class="text-xs">
                            <th class="w-8"><input type="checkbox" class="checkbox checkbox-xs" :checked="allSelected" :indeterminate="selected.length && !allSelected" @change="toggleAll($event.target.checked)" aria-label="{{ __('Chọn tất cả') }}"></th>
                            <th>{{ __('Hoạt động') }}</th>
                            <th class="hidden w-32 md:table-cell">{{ __('Thời gian') }}</th>
                            <th class="hidden w-40 lg:table-cell">{{ __('Địa điểm') }}</th>
                            <th class="hidden w-52 xl:table-cell">{{ __('Chủ trì · phối hợp') }}</th>
                            <th class="w-36">{{ __('Tiến độ') }}</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    @foreach(['organizer' => $byOrganizer, 'month' => $byBucket] as $mode => $sets)
                    <tbody x-show="groupBy === '{{ $mode }}'" @if($mode !== 'organizer') x-cloak @endif>
                        @foreach($sets as $setKey => $set)
                        @php $ids = $set->pluck('id')->all(); @endphp
                        @if($mode === 'month' || $isHost)
                        <tr x-show="anyVisible(@js($ids))" class="bg-base-200/60">
                            <td colspan="7" class="py-1.5">
                                <span class="text-xs font-semibold">{{ $mode === 'organizer' ? ($set->first()->organizer_label ?? __('Chưa gán địa phương')) : ($bucketLabels[$setKey] ?? $setKey) }}</span>
                                <span class="ml-1 text-xs tabular-nums text-base-content/50" x-text="countVisible(@js($ids))">{{ count($ids) }}</span>
                            </td>
                        </tr>
                        @endif
                        @foreach($set as $r)
                        <tr @if($mode === 'organizer') id="activity-{{ $r->id }}" @endif x-show="shows({{ $r->id }})"
                            class="cursor-pointer align-top hover:bg-base-200/40 {{ $r->is_past ? 'opacity-70' : '' }} {{ $r->status === 'cancelled' ? 'opacity-50' : '' }}"
                            :class="(highlight === {{ $r->id }} || selected.includes({{ $r->id }})) && 'bg-primary/5'"
                            @click="if (!$event.target.closest('a,button,input,label')) openForm({{ $r->id }})">
                            <td><input type="checkbox" class="checkbox checkbox-xs" :checked="selected.includes({{ $r->id }})" @change="toggleSelect({{ $r->id }})" aria-label="{{ __('Chọn') }}"></td>
                            <td class="min-w-64">
                                <p class="font-medium leading-snug {{ $r->status === 'cancelled' ? 'line-through' : '' }}">{{ $r->title }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1 text-xs text-base-content/50">
                                    <span class="md:hidden">{{ $r->time_text }} ·</span>
                                    @if($mode === 'month' && $isHost)<span class="font-medium text-base-content/70">{{ $r->organizer_label }}</span>@endif
                                    @if($r->group_id && isset($groupLabels[$r->group_id]))<span class="badge badge-outline badge-xs" title="{{ $groupLabels[$r->group_id]->label }}">{{ $groupLabels[$r->group_id]->code ?: \Illuminate\Support\Str::limit($groupLabels[$r->group_id]->name, 24) }}</span>@endif
                                    @foreach($r->tags as $tag)<span class="badge badge-ghost badge-xs">{{ $tag }}</span>@endforeach
                                    @if($r->is_abroad)<span class="badge badge-secondary badge-soft badge-xs lg:hidden">{{ $r->venue_country }}</span>@endif
                                </div>
                                @php $extras = collect((array) $r->extra_fields)->take(3); @endphp
                                @if($extras->isNotEmpty() && $r->group_id)
                                <p class="mt-1 text-xs text-base-content/50">
                                    @foreach($extras as $k => $v)
                                    @php $def = collect($fieldsByGroup[$r->group_id] ?? [])->firstWhere('key', $k); @endphp
                                    <span class="mr-2">{{ $def['label'] ?? $k }}: <span class="text-base-content/70">{{ \Illuminate\Support\Str::limit((string) $v, 40) }}</span></span>
                                    @endforeach
                                </p>
                                @endif
                            </td>
                            <td class="hidden text-xs md:table-cell">
                                <p class="font-medium">{{ $r->time_text }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($r->is_lunar)<span class="badge badge-warning badge-soft badge-xs">{{ __('Âm lịch') }}</span>@endif
                                    @if($r->is_tentative)<span class="badge badge-ghost badge-xs">{{ __('Dự kiến') }}</span>@endif
                                    @if($r->days_until !== null && $r->days_until <= 60 && $r->date_precision === 'day')<span class="badge badge-info badge-soft badge-xs">{{ __('còn :d ngày', ['d' => $r->days_until]) }}</span>@endif
                                </div>
                            </td>
                            <td class="hidden text-xs lg:table-cell">
                                @if($r->is_abroad)
                                    <span class="badge badge-secondary badge-soft badge-sm whitespace-nowrap">{{ $r->venue_country }}</span>
                                @elseif($r->venue_key === 'none')
                                    <span class="italic text-warning">{{ __('Chưa rõ') }}</span>
                                @elseif($r->is_home)
                                    <span class="text-base-content/45" title="{{ $r->venue_text }}">{{ __('Tại địa phương') }}</span>
                                @else
                                    <p>{{ $r->venue_text }}</p>
                                    @if($r->is_away)<span class="badge badge-accent badge-soft badge-xs mt-1 whitespace-nowrap">{{ __('Ngoài địa bàn') }}</span>@endif
                                @endif
                            </td>
                            <td class="hidden text-xs xl:table-cell">
                                @if($mainHost && $r->host_agency === $mainHost)
                                    <span class="inline-flex items-center gap-1 text-base-content/45" title="{{ $r->host_agency }}"><span class="size-1.5 rounded-full bg-primary/60"></span>{{ __('Đầu mối chính') }}</span>
                                @else
                                    <p class="line-clamp-2">{{ $r->host_agency ?: '—' }}</p>
                                @endif
                                @if($r->partner_agencies && ! str_starts_with($r->partner_agencies, 'Các cơ quan'))<p class="mt-0.5 line-clamp-1 text-base-content/45" title="{{ $r->partner_agencies }}">+ {{ $r->partner_agencies }}</p>@endif
                            </td>
                            <td class="text-xs">
                                <span class="badge badge-sm whitespace-nowrap {{ $r->status_badge }}">{{ $r->status_label }}</span>
                                <div class="mt-1.5 flex items-center gap-1" title="{{ __('Ngày cụ thể') }}: {{ $r->ready['date'] ? '✓' : '✗' }} · {{ __('Địa điểm') }}: {{ $r->ready['venue'] ? '✓' : '✗' }} · {{ __('Sự kiện công khai') }}: {{ $r->ready['event'] ? '✓' : '✗' }}">
                                    @foreach($r->ready as $ok)<span class="h-1.5 w-4 rounded-full {{ $ok ? 'bg-success' : 'bg-base-content/15' }}"></span>@endforeach
                                </div>
                                @forelse($r->events as $e)
                                <a href="{{ $e['edit_url'] }}" class="mt-1 flex max-w-36 items-center gap-1 text-primary hover:underline" title="{{ $e['title'] }}"><span class="truncate">{{ __('Sự kiện') }}: {{ $e['status_label'] }}</span> ↗</a>
                                @empty
                                    @if($canCreateEvent)
                                    <a href="{{ route('backend.event.create', ['activity' => $r->id]) }}" class="mt-1 inline-block whitespace-nowrap text-primary hover:underline">+ {{ __('Tạo sự kiện') }}</a>
                                    @endif
                                @endforelse
                            </td>
                            <td>
                                <button type="button" class="btn btn-ghost btn-xs btn-square" @click="openForm({{ $r->id }})" title="{{ __('Sửa') }}">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.2 5.2l3.6 3.6M4 20h4L18.5 9.5a2.5 2.5 0 00-3.6-3.6L4 16.4V20z"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                        @endforeach
                    </tbody>
                    @endforeach
                    <tbody>
                        <tr x-show="visibleCount === 0" @if($rows->isNotEmpty()) x-cloak @endif>
                            <td colspan="7" class="py-12 text-center text-sm text-base-content/50">
                                @if($rows->isEmpty())
                                    {{ __('Chưa có hoạt động nào. Thêm từng hoạt động hoặc dán bảng từ Excel/Word bằng "Nhập từ bảng tính".') }}
                                @else
                                    {{ __('Không có hoạt động khớp bộ lọc.') }} <button type="button" class="link" @click="reset()">{{ __('Xoá lọc') }}</button>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div x-show="drawer" x-cloak class="fixed inset-0 z-[1000] flex justify-end" @keydown.escape.window="closeForm()">
        <div class="absolute inset-0 bg-black/40" @click="closeForm()" x-show="drawer" x-transition.opacity></div>
        <form method="POST" :action="formAction" x-show="drawer" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
              class="relative flex h-full w-full max-w-2xl flex-col bg-base-100 shadow-2xl">
            @csrf
            <input type="hidden" name="_method" :value="form.id ? 'PUT' : 'POST'">
            <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
            <input type="hidden" name="activity_id" :value="form.id || ''">
            <header class="flex items-center gap-3 border-b border-base-200 px-5 py-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-base-content/50">{{ $campaign->year }} · {{ $campaign->name_vi }}</p>
                    <h2 class="truncate font-semibold" x-text="form.id ? @js(__('Sửa hoạt động')) : @js(__('Thêm hoạt động'))"></h2>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="closeForm()" aria-label="{{ __('Đóng') }}">✕</button>
            </header>

            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-4">
                @if($errors->activity->any())
                <div class="alert alert-error alert-soft text-sm"><ul class="list-inside list-disc">@foreach($errors->activity->all() as $msg)<li>{{ $msg }}</li>@endforeach</ul></div>
                @endif

                <fieldset class="grid gap-3 sm:grid-cols-2">
                    <label class="form-control sm:col-span-2">
                        <span class="label-text mb-1 text-xs font-medium">{{ __('Tên hoạt động') }} <span class="text-error">*</span></span>
                        <textarea name="title" x-ref="titleInput" x-model="form.title" rows="2" required maxlength="500" class="textarea textarea-sm w-full"></textarea>
                    </label>
                    <label class="form-control">
                        <span class="label-text mb-1 text-xs font-medium">{{ __('Nhóm chương trình') }}</span>
                        <select name="group_id" x-model="form.group_id" class="select select-sm w-full">
                            <option value="">{{ __('— Chưa phân nhóm —') }}</option>
                            @foreach($groupTree as $g)
                            <option value="{{ $g->id }}">{{ str_repeat('— ', $g->depth) }}{{ $g->label }}{{ $g->province_name ? ' ('.$g->province_name.')' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-control">
                        <span class="label-text mb-1 text-xs font-medium">{{ __('Trạng thái') }}</span>
                        <select name="status" x-model="form.status" class="select select-sm w-full">
                            @foreach($statusOptions as $opt)<option value="{{ $opt['value'] }}">{{ $opt['text'] }}</option>@endforeach
                        </select>
                    </label>
                </fieldset>

                <fieldset class="rounded-box border border-base-200 p-4">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Đơn vị tổ chức') }}</legend>
                    @if($isHost)
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Địa phương tổ chức') }}</span>
                            <select x-ref="organizerSelect" name="organizer_province_id" placeholder="{{ __('Chọn tỉnh/thành') }}"></select>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('hoặc đơn vị khác') }}</span>
                            <input type="text" name="organizer_name" x-model="form.organizer_name" :disabled="!!form.organizer_province_id" maxlength="255" class="input input-sm w-full" placeholder="{{ __('VD: Bộ VHTTDL, Hiệp hội Du lịch…') }}">
                        </label>
                    </div>
                    @else
                    <input type="hidden" name="organizer_province_id" value="{{ $province->getKey() }}">
                    <p class="text-sm">{{ $province->name }}</p>
                    @endif
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Cơ quan chủ trì') }}</span>
                            <textarea name="host_agency" x-model="form.host_agency" rows="2" maxlength="500" class="textarea textarea-sm w-full"></textarea>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Cơ quan phối hợp') }}</span>
                            <textarea name="partner_agencies" x-model="form.partner_agencies" rows="2" maxlength="2000" class="textarea textarea-sm w-full"></textarea>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="rounded-box border border-base-200 p-4">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Thời gian') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="form-control sm:col-span-2">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Thời gian theo văn bản') }}</span>
                            <input type="text" name="time_label" x-model="form.time_label" @input="onTimeLabel()" maxlength="160" class="input input-sm w-full" placeholder="{{ __('VD: Tháng 4/2027, Quý II/2027, Rằm tháng 8 Âm lịch') }}">
                            <span class="mt-1 text-xs text-base-content/50">{{ __('Ghi nguyên văn. Để trống ngày bên dưới, hệ thống tự suy ra khoảng tháng/quý/năm để sắp xếp và thống kê.') }}</span>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Ngày diễn ra') }}</span>
                            <div class="flex gap-1">
                                <input type="text" x-ref="dates" class="input input-sm w-full" placeholder="{{ __('Chọn ngày hoặc khoảng ngày') }}">
                                <button type="button" class="btn btn-ghost btn-sm btn-square" x-show="form.starts_on" @click="clearDates()" title="{{ __('Xoá ngày') }}">✕</button>
                            </div>
                            <input type="hidden" name="starts_on" :value="form.starts_on">
                            <input type="hidden" name="ends_on" :value="form.starts_on ? form.ends_on : ''">
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Độ chính xác') }}</span>
                            <select name="date_precision" x-model="form.date_precision" class="select select-sm w-full" :disabled="!form.starts_on">
                                @foreach($precisionOptions as $opt)<option value="{{ $opt['value'] }}">{{ $opt['text'] }}</option>@endforeach
                            </select>
                        </label>
                        <label class="label cursor-pointer justify-start gap-2 sm:col-span-2">
                            <input type="checkbox" name="is_lunar" value="1" x-model="form.is_lunar" class="toggle toggle-sm toggle-warning">
                            <span class="text-sm">{{ __('Tính theo âm lịch') }}</span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="rounded-box border border-base-200 p-4">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Địa điểm') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="form-control sm:col-span-2">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Địa điểm theo văn bản') }}</span>
                            <input type="text" name="venue_text" x-model="form.venue_text" maxlength="500" class="input input-sm w-full">
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Tỉnh/thành diễn ra') }}</span>
                            <select x-ref="venueSelect" name="venue_province_id" placeholder="{{ __('Chọn nếu ở trong nước') }}"></select>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Quốc gia (nếu ở nước ngoài)') }}</span>
                            <input type="text" name="venue_country" x-model="form.venue_country" maxlength="120" list="ps-countries" class="input input-sm w-full">
                            <datalist id="ps-countries">@foreach(['Lào', 'Campuchia', 'Thái Lan', 'Singapore', 'Hàn Quốc', 'Nhật Bản', 'Trung Quốc', 'Úc', 'Đức', 'Pháp', 'Mỹ'] as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Hình thức') }}</span>
                            <select name="format" x-model="form.format" class="select select-sm w-full">
                                <option value="">—</option>
                                @foreach($formatOptions as $opt)<option value="{{ $opt['value'] }}">{{ $opt['text'] }}</option>@endforeach
                            </select>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-xs font-medium">{{ __('Loại hình') }}</span>
                            <select x-ref="tagsSelect" multiple placeholder="{{ __('Lễ hội, Thể thao, Xúc tiến…') }}"></select>
                            <input type="hidden" name="tags" :value="(form.tags || []).join(';')">
                        </label>
                    </div>
                </fieldset>

                <fieldset class="rounded-box border border-primary/30 bg-primary/5 p-4" x-show="fields.length" x-cloak>
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-primary">{{ __('Thông tin riêng của nhóm') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <template x-for="fd in fields" :key="fd.key">
                            <label class="form-control" :class="fd.type === 'textarea' && 'sm:col-span-2'">
                                <span class="label-text mb-1 text-xs font-medium"><span x-text="fd.label"></span> <span class="text-error" x-show="fd.required">*</span></span>
                                <template x-if="fd.type === 'textarea'"><textarea :name="'extra[' + fd.key + ']'" x-model="extra[fd.key]" rows="3" class="textarea textarea-sm w-full"></textarea></template>
                                <template x-if="fd.type === 'select'">
                                    <select :name="'extra[' + fd.key + ']'" x-model="extra[fd.key]" class="select select-sm w-full">
                                        <option value="">—</option>
                                        <template x-for="op in fd.options" :key="op"><option :value="op" x-text="op" :selected="extra[fd.key] === op"></option></template>
                                    </select>
                                </template>
                                <template x-if="!['textarea', 'select'].includes(fd.type)">
                                    <input :type="fd.type === 'number' ? 'number' : (fd.type === 'url' ? 'url' : (fd.type === 'date' ? 'date' : 'text'))" step="any" :name="'extra[' + fd.key + ']'" x-model="extra[fd.key]" class="input input-sm w-full">
                                </template>
                            </label>
                        </template>
                    </div>
                </fieldset>

                <fieldset class="grid gap-3 sm:grid-cols-2">
                    <label class="form-control">
                        <span class="label-text mb-1 text-xs font-medium">{{ __('Nguồn / căn cứ') }}</span>
                        <input type="text" name="source_ref" x-model="form.source_ref" maxlength="160" class="input input-sm w-full" placeholder="{{ __('VD: Phụ lục 03 #12, Kế hoạch số…') }}">
                    </label>
                    <label class="form-control sm:col-span-2">
                        <span class="label-text mb-1 text-xs font-medium">{{ __('Ghi chú nội bộ') }}</span>
                        <textarea name="notes" x-model="form.notes" rows="2" maxlength="2000" class="textarea textarea-sm w-full"></textarea>
                    </label>
                </fieldset>

                <div class="rounded-box border border-base-200 p-4" x-show="form.id">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Sự kiện công khai liên kết') }}</h3>
                        @if($canCreateEvent)
                        <a :href="eventUrl(form.id)" class="btn btn-primary btn-xs">+ {{ __('Tạo sự kiện từ hoạt động') }}</a>
                        @endif
                    </div>
                    <template x-for="ev in form.events" :key="ev.id">
                        <a :href="ev.edit_url" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-base-200">
                            <span class="badge badge-sm" :class="ev.status_badge" x-text="ev.status_label"></span>
                            <span class="min-w-0 flex-1 truncate" x-text="ev.title"></span>
                            <span class="text-base-content/40">↗</span>
                        </a>
                    </template>
                    <p x-show="!form.events.length" class="text-xs text-base-content/50">{{ __('Chưa có. Khi đã có ngày, địa điểm và ảnh chính thức, tạo sự kiện để đăng lên cổng thông tin (qua quy trình duyệt).') }}</p>
                </div>
            </div>

            <footer class="flex items-center gap-2 border-t border-base-200 px-5 py-3">
                <button type="button" x-show="form.id" class="btn btn-ghost btn-sm text-error" @click="confirmDelete()">{{ __('Xoá') }}</button>
                <button type="button" x-show="form.id" class="btn btn-ghost btn-sm" @click="duplicate()">{{ __('Nhân bản') }}</button>
                <div class="ml-auto flex gap-2">
                    <button type="button" class="btn btn-ghost btn-sm" @click="closeForm()">{{ __('Huỷ') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm" x-text="form.id ? @js(__('Lưu thay đổi')) : @js(__('Thêm hoạt động'))"></button>
                </div>
            </footer>
        </form>
    </div>
    <form method="POST" x-ref="deleteForm" class="hidden">@csrf @method('DELETE')</form>
    <form method="POST" x-ref="deleteGroupForm" class="hidden">@csrf @method('DELETE')</form>

    <dialog class="modal" :open="groupModal" @keydown.escape.prevent="groupModal = false">
        <form method="POST" action="{{ route('backend.provinces.activities.groups.save', $province) }}" class="modal-box max-w-2xl">
            @csrf
            <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
            <input type="hidden" name="group_id" :value="groupForm.id || ''">
            <h3 class="text-lg font-semibold" x-text="groupForm.id ? @js(__('Sửa nhóm chương trình')) : @js(__('Thêm nhóm chương trình'))"></h3>
            <p class="mt-1 text-xs text-base-content/50">{{ __('Nhóm thể hiện khuôn khổ: phụ lục của đề án, chương trình riêng của một địa phương, chuỗi sự kiện… Nhóm con kế thừa trường riêng của nhóm cha.') }}</p>
            @if($errors->group->any())
            <div class="alert alert-error alert-soft mt-3 text-sm"><ul class="list-inside list-disc">@foreach($errors->group->all() as $msg)<li>{{ $msg }}</li>@endforeach</ul></div>
            @endif
            <div class="mt-4 grid gap-3 sm:grid-cols-[8rem_1fr]">
                <label class="form-control">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Mã') }}</span>
                    <input type="text" name="code" x-model="groupForm.code" maxlength="30" class="input input-sm w-full font-mono" placeholder="PL03">
                </label>
                <label class="form-control">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Tên nhóm') }} <span class="text-error">*</span></span>
                    <input type="text" name="name" x-model="groupForm.name" required maxlength="255" class="input input-sm w-full">
                </label>
                <label class="form-control sm:col-span-2">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Thuộc nhóm') }}</span>
                    <select name="parent_id" x-model="groupForm.parent_id" class="select select-sm w-full">
                        <option value="">{{ __('— Nhóm gốc —') }}</option>
                        <template x-for="g in groupParentOptions()" :key="g.id">
                            <option :value="g.id" x-text="'— '.repeat(g.depth) + g.label" :selected="String(groupForm.parent_id) === String(g.id)"></option>
                        </template>
                    </select>
                </label>
                @if($isHost)
                <label class="form-control sm:col-span-2">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Phạm vi') }}</span>
                    <select name="province_id" x-model="groupForm.province_id" class="select select-sm w-full">
                        <option value="">{{ __('Dùng chung cho mọi địa phương') }}</option>
                        @foreach($provinces as $p)<option value="{{ $p->id }}">{{ __('Chương trình riêng của :p', ['p' => $p->name]) }}</option>@endforeach
                    </select>
                </label>
                @else
                <p class="text-xs text-base-content/60 sm:col-span-2">{{ __('Nhóm do tỉnh tạo là chương trình riêng của :p, chỉ tỉnh này và tỉnh chủ trì sửa được.', ['p' => $province->name]) }}</p>
                @endif
                <label class="form-control sm:col-span-2">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Mô tả / căn cứ') }}</span>
                    <textarea name="description" x-model="groupForm.description" rows="2" maxlength="2000" class="textarea textarea-sm w-full"></textarea>
                </label>
            </div>

            <div class="mt-4">
                <div class="mb-2 flex items-center justify-between">
                    <h4 class="text-sm font-semibold">{{ __('Trường dữ liệu riêng') }}</h4>
                    <button type="button" class="btn btn-ghost btn-xs" @click="addField()">+ {{ __('Thêm trường') }}</button>
                </div>
                <p x-show="!groupForm.fields.length" class="text-xs text-base-content/50">{{ __('VD: Quy mô khách dự kiến (số), Kinh phí (số), Link kế hoạch (URL), Cấp tổ chức (danh sách chọn).') }}</p>
                <div class="space-y-2">
                    <template x-for="(fd, i) in groupForm.fields" :key="i">
                        <div class="grid grid-cols-[1fr_7rem_auto_auto] items-start gap-2 rounded-lg bg-base-200/50 p-2">
                            <div class="space-y-1">
                                <input type="text" :name="'fields[' + i + '][label]'" x-model="fd.label" class="input input-xs w-full" placeholder="{{ __('Tên trường') }}" maxlength="80">
                                <input type="text" :name="'fields[' + i + '][options]'" x-model="fd.options" x-show="fd.type === 'select'" class="input input-xs w-full" placeholder="{{ __('Các lựa chọn, cách nhau bởi dấu ;') }}">
                                <input type="hidden" :name="'fields[' + i + '][key]'" :value="fd.key">
                            </div>
                            <select :name="'fields[' + i + '][type]'" x-model="fd.type" class="select select-xs w-full">
                                @foreach($fieldTypes as $ft)
                                <option value="{{ $ft }}">{{ ['text' => __('Văn bản'), 'textarea' => __('Đoạn văn'), 'number' => __('Số'), 'url' => __('Liên kết'), 'date' => __('Ngày'), 'select' => __('Danh sách chọn')][$ft] }}</option>
                                @endforeach
                            </select>
                            <label class="label cursor-pointer gap-1 py-0 text-xs"><input type="checkbox" :name="'fields[' + i + '][required]'" value="1" x-model="fd.required" class="checkbox checkbox-xs"> {{ __('Bắt buộc') }}</label>
                            <button type="button" class="btn btn-ghost btn-xs btn-square text-error" @click="removeField(i)">✕</button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="modal-action">
                <button type="button" x-show="groupForm.id" class="btn btn-ghost btn-sm mr-auto text-error" @click="confirmDeleteGroup()">{{ __('Xoá nhóm') }}</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="groupModal = false">{{ __('Huỷ') }}</button>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('Lưu nhóm') }}</button>
            </div>
        </form>
        <div class="modal-backdrop" @click="groupModal = false"></div>
    </dialog>

    <dialog class="modal" :open="importOpen" @keydown.escape.prevent="importOpen = false">
        <form method="POST" action="{{ route('backend.provinces.activities.import', $province) }}" class="modal-box max-w-4xl">
            @csrf
            <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
            <input type="hidden" name="rows" :value="importJson">
            <h3 class="text-lg font-semibold">{{ __('Nhập hoạt động từ bảng tính') }}</h3>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Sao chép các dòng từ Excel, Google Sheets hoặc bảng Word rồi dán vào ô bên dưới. Thứ tự cột: Địa phương | Hoạt động | Thời gian | Địa điểm | Cơ quan chủ trì | Cơ quan phối hợp. Có cột TT ở đầu cũng được, hệ thống tự bỏ.') }}</p>
            @unless($isHost)
            <p class="mt-1 text-xs text-info">{{ __('Cột Địa phương được bỏ qua, mọi dòng ghi nhận cho :p.', ['p' => $province->name]) }}</p>
            @endunless
            @if($errors->import->any())
            <div class="alert alert-error alert-soft mt-3 text-sm">{{ $errors->import->first() }}</div>
            @endif
            <textarea x-model="importText" rows="6" class="textarea textarea-sm mt-3 w-full font-mono text-xs" placeholder="{{ __('Dán dữ liệu tại đây…') }}"></textarea>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <label class="form-control">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Đưa vào nhóm') }}</span>
                    <select name="group_id" x-model="importGroup" class="select select-sm w-full">
                        <option value="">{{ __('— Chưa phân nhóm —') }}</option>
                        @foreach($groupTree as $g)<option value="{{ $g->id }}">{{ str_repeat('— ', $g->depth) }}{{ $g->label }}</option>@endforeach
                    </select>
                </label>
                <label class="form-control">
                    <span class="label-text mb-1 text-xs font-medium">{{ __('Ghi nguồn') }}</span>
                    <input type="text" name="source" x-model="importSource" maxlength="120" class="input input-sm w-full" placeholder="{{ __('VD: Kế hoạch số 12/KH-UBND') }}">
                </label>
                <label class="label cursor-pointer justify-start gap-2 self-end">
                    <input type="checkbox" x-model="importSkipHeader" class="checkbox checkbox-sm">
                    <span class="text-sm">{{ __('Dòng đầu là tiêu đề') }}</span>
                </label>
            </div>
            <div class="mt-3 max-h-64 overflow-auto rounded-box border border-base-200" x-show="importRows.length">
                <table class="table table-xs">
                    <thead><tr><th>{{ __('Địa phương') }}</th><th>{{ __('Hoạt động') }}</th><th>{{ __('Thời gian') }}</th><th>{{ __('Địa điểm') }}</th><th>{{ __('Chủ trì') }}</th><th>{{ __('Phối hợp') }}</th></tr></thead>
                    <tbody>
                        <template x-for="(r, i) in importRows.slice(0, 50)" :key="i">
                            <tr :class="!r[1] && 'opacity-40 line-through'"><template x-for="(c, j) in [0,1,2,3,4,5]" :key="j"><td class="max-w-48 truncate" x-text="r[c] || ''"></td></template></tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="modal-action">
                <span class="mr-auto self-center text-xs text-base-content/60" x-show="importRows.length"><span x-text="importRows.filter((r) => r[1]).length"></span> {{ __('dòng hợp lệ') }}</span>
                <button type="button" class="btn btn-ghost btn-sm" @click="importOpen = false">{{ __('Huỷ') }}</button>
                <button type="submit" class="btn btn-primary btn-sm" :disabled="!importRows.some((r) => r[1])">{{ __('Nhập') }}</button>
            </div>
        </form>
        <div class="modal-backdrop" @click="importOpen = false"></div>
    </dialog>
    @endif
</div>
@endsection

@push('scripts')
    @vite([
        'resources/js/modules/tom-select.js',
        'resources/js/modules/flatpickr.js',
        'Modules/ProvinceShowcase/resources/assets/js/province-showcase.js',
    ], 'build/backend')
@endpush

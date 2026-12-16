@extends('layouts.backend')
@section('title', __('Sự kiện'))

@section('content')
<div x-data="eventListPage({{ Js::from([
    'apiUrl' => route('backend.api.events.items'),
]) }})">

    @foreach(['success','error'] as $type)
        @if(session($type))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             x-transition.opacity.duration.500ms
             class="alert alert-{{ $type }} mb-4 text-sm">
            <span>{{ session($type) }}</span>
            <button @click="show = false" class="btn btn-ghost btn-xs ml-auto">✕</button>
        </div>
        @endif
    @endforeach

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl font-bold text-base-content">{{ __('Sự kiện') }}</h1>
            <p class="text-sm text-base-content/50 mt-0.5">{{ __('Sự kiện độc giả nộp qua cổng thông tin, hoặc toà soạn/vận hành tự nhập trực tiếp') }}</p>
        </div>
        <div class="flex items-center gap-2">
            @can('event_category.manage')
            <a href="{{ route('backend.event.categories.index') }}" class="btn btn-ghost btn-sm">{{ __('Danh mục sự kiện') }}</a>
            @endcan
            @can('create', \Modules\Event\Models\Event::class)
            <a href="{{ route('backend.event.create') }}" class="btn btn-primary btn-sm gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                {{ __('Thêm sự kiện') }}
            </a>
            @endcan
        </div>
    </div>

    @php
        $statusCards = [
            ['submitted', __('Chờ duyệt'), 'text-warning', 'bg-warning'],
            ['approved', __('Chờ xuất bản'), 'text-info', 'bg-info'],
            ['published', __('Đã xuất bản'), 'text-success', 'bg-success'],
            ['rejected', __('Từ chối'), 'text-error', 'bg-error'],
            ['expired', __('Hết hạn'), 'text-base-content/60', 'bg-base-content/30'],
            ['archived', __('Lưu trữ'), 'text-base-content/60', 'bg-base-content/20'],
        ];
        $eventTotal = (int) $statusCounts->sum();
        $catChildren = $categories->groupBy(fn ($c) => (int) $c->parent_id);
        $catTree = collect();
        $walk = function (int $parent, int $depth) use (&$walk, $catChildren, $catTree) {
            foreach ($catChildren->get($parent, collect()) as $c) {
                $catTree->push((object) ['id' => $c->id, 'name' => $c->name, 'depth' => $depth]);
                $walk($c->id, $depth + 1);
            }
        };
        $walk(0, 0);
        $canCreate = auth()->user()?->can('create', \Modules\Event\Models\Event::class);
    @endphp

    <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4 xl:grid-cols-8">
        <button type="button" class="rounded-box border border-base-200 bg-base-100 p-3 text-left transition hover:border-primary/40" :class="!filters.status && !filters.campaign && 'ring-2 ring-primary/40'" @click="quick({})">
            <p class="text-xs text-base-content/50">{{ __('Tất cả') }}</p>
            <p class="text-xl font-bold tabular-nums">{{ $eventTotal }}</p>
            <p class="text-[0.65rem] text-base-content/40">{{ __(':n đang diễn ra', ['n' => $runningCount]) }}</p>
        </button>
        @foreach($statusCards as [$st, $label, $text, $bar])
        @php $n = (int) ($statusCounts[$st] ?? 0); @endphp
        <button type="button" class="rounded-box border border-base-200 bg-base-100 p-3 text-left transition hover:border-primary/40 {{ $n ? '' : 'opacity-60' }}" :class="filters.status === '{{ $st }}' && 'ring-2 ring-primary/40'" @click="quick({ status: '{{ $st }}' })">
            <p class="truncate text-xs text-base-content/50">{{ $label }}</p>
            <p class="text-xl font-bold tabular-nums {{ $n ? $text : '' }}">{{ $n }}</p>
            <span class="mt-1 block h-1 overflow-hidden rounded-full bg-base-200"><span class="block h-full {{ $bar }}" style="width: {{ $eventTotal ? round($n / $eventTotal * 100) : 0 }}%"></span></span>
        </button>
        @endforeach
        <button type="button" class="rounded-box border border-primary/30 bg-primary/5 p-3 text-left transition hover:border-primary" :class="filters.campaign === 'any' && 'ring-2 ring-primary/40'" @click="quick({ campaign: 'any' })">
            <p class="truncate text-xs text-primary/80">{{ __('Thuộc chiến dịch') }}</p>
            <p class="text-xl font-bold tabular-nums text-primary">{{ $linkedCount }}</p>
            <p class="text-[0.65rem] text-base-content/40">{{ __('liên kết hoạt động') }}</p>
        </button>
    </div>

    @if($coverage)
    <section class="card mb-4 border border-base-200 bg-base-100 shadow-sm" x-data="{ open: localStorage.getItem('ev.cov') !== '0' }" x-init="$watch('open', v => localStorage.setItem('ev.cov', v ? '1' : '0'))">
        <header class="flex flex-wrap items-center gap-3 border-b border-base-200 px-4 py-3">
            <div class="mr-auto min-w-0">
                <h2 class="flex items-center gap-2 text-base font-semibold">
                    <svg class="size-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.8 10.2a4 4 0 010 5.6l-3 3a4 4 0 01-5.6-5.6l1.5-1.5m3.5-1.5a4 4 0 010-5.6l3-3a4 4 0 015.6 5.6l-1.5 1.5"/></svg>
                    {{ __('Liên kết chiến dịch') }}
                </h2>
                <p class="text-xs text-base-content/50">{{ __('Từ hoạt động trong kế hoạch đến sự kiện công khai trên cổng thông tin') }}</p>
            </div>
            <div class="w-full sm:w-72">
                <select data-cov-picker aria-label="{{ __('Chiến dịch') }}">
                    @foreach($coverage['campaigns'] as $c)
                    <option value="{{ route('backend.event.index', ['cov' => $c->id]) }}" data-count="{{ $c->activities_count }}" @selected($c->id === $coverage['campaign']->id)>{{ $c->year }} · {{ $c->name_vi }}</option>
                    @endforeach
                </select>
            </div>
            <a href="{{ route('backend.provinces.index') }}#activity-radar" class="btn btn-ghost btn-sm">{{ __('Radar tỉnh thành') }} →</a>
            <button type="button" class="btn btn-ghost btn-sm btn-square" @click="open = !open" :aria-expanded="open">
                <svg class="size-4 transition" :class="!open && '-rotate-90'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
        </header>
        <div x-show="open" x-collapse>
            <div class="grid divide-base-200 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.25fr)] lg:divide-x">
                <div class="p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Độ phủ sự kiện') }}</p>
                    <div class="mt-3 flex items-end gap-4">
                        <div>
                            <p class="text-4xl font-bold tabular-nums text-primary">{{ $coverage['coverage'] }}<span class="text-lg">%</span></p>
                            <p class="text-xs text-base-content/50">{{ __('hoạt động đã có sự kiện') }}</p>
                        </div>
                        <div class="pb-1">
                            <p class="text-xl font-semibold tabular-nums text-success">{{ $coverage['published_rate'] }}%</p>
                            <p class="text-xs text-base-content/50">{{ __('đã xuất bản') }}</p>
                        </div>
                    </div>
                    @php $ct = max(1, $coverage['total']); @endphp
                    <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-base-200">
                        <span class="bg-success" style="width: {{ $coverage['published'] / $ct * 100 }}%" title="{{ __('Đã xuất bản') }}"></span>
                        <span class="bg-warning" style="width: {{ $coverage['pending'] / $ct * 100 }}%" title="{{ __('Đang duyệt') }}"></span>
                    </div>
                    <ol class="mt-4 space-y-2 text-sm">
                        @foreach([
                            [__('Hoạt động trong kế hoạch'), $coverage['total'], 'bg-base-content/30', null],
                            [__('Đã tạo sự kiện'), $coverage['with_event'], 'bg-primary', "quick({ campaign: '".$coverage['campaign']->id."' })"],
                            [__('Đang chờ duyệt / xuất bản'), $coverage['pending'], 'bg-warning', null],
                            [__('Đã xuất bản công khai'), $coverage['published'], 'bg-success', null],
                            [__('Chưa có sự kiện'), $coverage['without_event'], 'bg-base-300', null],
                        ] as [$label, $value, $dot, $action])
                        <li class="flex items-center gap-2">
                            <span class="size-2.5 shrink-0 rounded-full {{ $dot }}"></span>
                            @if($action)
                            <button type="button" class="link link-hover flex-1 text-left" @click="{{ $action }}">{{ $label }}</button>
                            @else
                            <span class="flex-1">{{ $label }}</span>
                            @endif
                            <span class="font-semibold tabular-nums">{{ $value }}</span>
                        </li>
                        @endforeach
                    </ol>
                </div>

                <div class="border-t border-base-200 p-4 lg:border-t-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Theo địa phương tổ chức') }}</p>
                    @php $pmax = max(1, $coverage['provinces']->max('total')); @endphp
                    <div class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1" x-data="{ more: false }">
                        @foreach($coverage['provinces'] as $i => $p)
                        <a @if($p->province_id) href="{{ route('backend.provinces.activities.index', ['province' => $p->province_id, 'campaign' => $coverage['campaign']->id]) }}" @endif
                           @if($i >= 8) x-show="more" x-cloak @endif
                           class="grid grid-cols-[6.5rem_1fr_3rem] items-center gap-2 rounded px-1 text-xs hover:bg-base-200">
                            <span class="truncate font-medium" title="{{ $p->name }}">{{ $p->name }}</span>
                            <span class="relative h-2.5 overflow-hidden rounded-full bg-base-200" style="width: {{ max(12, round($p->total / $pmax * 100)) }}%">
                                <span class="absolute inset-y-0 left-0 bg-primary/40" style="width: {{ $p->with_event / $p->total * 100 }}%"></span>
                                <span class="absolute inset-y-0 left-0 bg-success" style="width: {{ $p->published / $p->total * 100 }}%"></span>
                            </span>
                            <span class="text-right tabular-nums text-base-content/60">{{ $p->with_event }}/{{ $p->total }}</span>
                        </a>
                        @endforeach
                        @if($coverage['provinces']->count() > 8)
                        <button type="button" class="btn btn-ghost btn-xs w-full" @click="more = !more" x-text="more ? @js(__('Thu gọn')) : @js(__('Xem thêm :n', ['n' => $coverage['provinces']->count() - 8]))"></button>
                        @endif
                    </div>
                    <p class="mt-3 flex flex-wrap gap-3 text-[0.65rem] text-base-content/50">
                        <span class="flex items-center gap-1"><span class="h-2 w-3 rounded-sm bg-success"></span>{{ __('Đã xuất bản') }}</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-3 rounded-sm bg-primary/40"></span>{{ __('Đã có sự kiện') }}</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-3 rounded-sm bg-base-200"></span>{{ __('Chưa có') }}</span>
                    </p>
                </div>

                <div class="border-t border-base-200 p-4 lg:border-t-0">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">{{ __('Sắp diễn ra, chưa có sự kiện') }}</p>
                        <span class="badge badge-warning badge-soft badge-sm">{{ $coverage['upcoming_total'] }}</span>
                    </div>
                    <ol class="mt-2 divide-y divide-base-200">
                        @forelse($coverage['upcoming'] as $a)
                        <li class="flex items-center gap-3 py-2">
                            <span class="flex w-11 shrink-0 flex-col items-center rounded-lg py-1 leading-none {{ $a->days <= 30 ? 'bg-error/10 text-error' : 'bg-base-200 text-base-content/70' }}">
                                <span class="text-[0.55rem] uppercase opacity-70">{{ __('còn') }}</span>
                                <span class="text-base font-bold tabular-nums">{{ $a->days }}</span>
                                <span class="text-[0.55rem] opacity-70">{{ __('ngày') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                @if($a->activity_url)
                                <a href="{{ $a->activity_url }}" class="line-clamp-1 text-xs font-medium hover:text-primary hover:underline" title="{{ $a->title }}">{{ $a->title }}</a>
                                @else
                                <span class="line-clamp-1 text-xs font-medium" title="{{ $a->title }}">{{ $a->title }}</span>
                                @endif
                                <span class="block truncate text-[0.7rem] text-base-content/50">{{ $a->province }} · {{ $a->time }}</span>
                                @unless($a->exact)<span class="badge badge-ghost badge-xs mt-0.5">{{ __('Chưa chốt ngày') }}</span>@endunless
                            </span>
                            @if($canCreate)
                            <a href="{{ route('backend.event.create', ['activity' => $a->id]) }}" class="btn btn-primary btn-xs btn-outline shrink-0">+ {{ __('Sự kiện') }}</a>
                            @endif
                        </li>
                        @empty
                        <li class="py-8 text-center text-xs text-base-content/50">{{ __('Mọi hoạt động sắp tới đều đã có sự kiện.') }}</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </div>
    </section>
    @endif

    <div class="section-page">
        <div class="card bg-base-100 mb-4">
            <div class="card-body py-3 px-3">
                <div class="grid grid-cols-1 gap-3 items-end sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-[minmax(0,1.6fr)_repeat(5,minmax(0,1fr))]">

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Tìm kiếm') }}</span></label>
                        <div class="input input-sm input-bordered flex items-center gap-2 bg-base-100">
                            <svg class="w-3.5 h-3.5 text-base-content/40 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="filters.search" @input.debounce.350ms="onFilterChange()"
                                   placeholder="{{ __('Nhập tiêu đề sự kiện...') }}" class="grow bg-transparent outline-none text-sm">
                            <button x-show="filters.search" @click="clearSearch()"
                                    class="text-base-content/30 hover:text-base-content transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Trạng thái') }}</span></label>
                        <select id="ts-status" class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            @foreach(\Modules\Event\Enums\EventStatus::cases() as $s)
                            <option value="{{ $s->value }}">{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Chiến dịch') }}</span></label>
                        <select id="ts-campaign" class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            <option value="any">{{ __('Thuộc chiến dịch bất kỳ') }}</option>
                            <option value="none">{{ __('Không thuộc chiến dịch') }}</option>
                            @foreach($campaignOptions as $c)
                            <option value="{{ $c->id }}">{{ $c->year }} · {{ $c->name_vi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Danh mục') }}</span></label>
                        <select id="ts-category" class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            @foreach($catTree as $c)
                            <option value="{{ $c->id }}">{{ str_repeat('— ', $c->depth) }}{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Tỉnh/thành diễn ra') }}</span></label>
                        <select id="ts-province" class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            @foreach($provinces as $p)
                            <option value="{{ $p->province_code }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Khoảng thời gian') }}</span></label>
                        <input type="text" x-ref="range" class="input input-sm input-bordered w-full" placeholder="{{ __('Từ ngày – đến ngày') }}" readonly>
                    </div>

                </div>

                <div class="flex justify-end">
                    <button @click="reset()" x-show="hasFilters" x-cloak x-transition
                            class="btn btn-ghost btn-sm gap-1.5 text-error mt-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        {{ __('Đặt lại') }}
                    </button>
                </div>

                <div x-show="activeChips.length > 0" x-cloak x-transition
                     class="flex flex-wrap gap-2 pt-3 mt-3 border-t border-base-200">
                    <span class="text-xs text-base-content/40 self-center">{{ __('Đang lọc:') }}</span>
                    <template x-for="chip in activeChips" :key="chip.key">
                        <span class="badge badge-sm gap-1 cursor-pointer hover:badge-error transition-colors"
                              @click="removeChip(chip.key)">
                            <span x-text="chip.label"></span>
                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0 overflow-hidden tabulator-daisy">
                <div id="event-table"></div>
            </div>
        </div>
    </div>

</div>

{{-- ── Modal Từ chối — dùng chung 1 modal cho mọi hàng (window.eventRejectConfirm) ────── --}}
<dialog id="eventRejectModal" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg">{{ __('Từ chối sự kiện') }}</h3>
        <p class="text-sm text-base-content/60 mt-1" id="eventRejectTitle"></p>
        <div class="form-control mt-4">
            <label class="label py-0 pb-1.5"><span class="label-text font-medium">{{ __('Lý do từ chối') }} <span class="text-error">*</span></span></label>
            <textarea id="eventRejectReason" rows="3" maxlength="255"
                      class="textarea textarea-bordered textarea-sm w-full"
                      placeholder="{{ __('VD: Thiếu thông tin địa điểm, thông tin chưa chính xác...') }}"></textarea>
            <p class="text-xs text-base-content/40 mt-1">{{ __('Lý do này sẽ được gửi qua email cho người nộp.') }}</p>
        </div>
        <div class="modal-action mt-4">
            <button id="eventConfirmRejectBtn" class="btn btn-error btn-sm">{{ __('Từ chối sự kiện') }}</button>
            <button class="btn btn-ghost btn-sm" onclick="eventRejectModal.close()">{{ __('Huỷ') }}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

{{-- ── Modal Lưu trữ — thay window.confirm() bằng modal chung ─────────────────────── --}}
<dialog id="eventArchiveModal" class="modal">
    <div class="modal-box max-w-sm">
        <h3 class="font-bold text-lg">{{ __('Lưu trữ sự kiện') }}</h3>
        <p class="py-3 text-sm text-base-content/70">
            {{ __('Lưu trữ') }} <strong id="eventArchiveTitle" class="text-base-content"></strong>{{ __('? Sự kiện sẽ không còn hiển thị công khai.') }}
        </p>
        <div class="modal-action mt-4">
            <button id="eventConfirmArchiveBtn" class="btn btn-error btn-sm">{{ __('Lưu trữ sự kiện') }}</button>
            <button class="btn btn-ghost btn-sm" onclick="eventArchiveModal.close()">{{ __('Huỷ') }}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>
@endsection

@push('styles')
    <x-tabulator-theme />
    @vite(['Modules/Event/resources/assets/sass/event.scss'], 'build/backend')
@endpush

@push('scripts')
    @vite([
        'resources/js/modules/tabulator.js',
        'resources/js/modules/tom-select.js',
        'resources/js/modules/flatpickr.js',
        'Modules/Event/resources/assets/js/event.js',
    ], 'build/backend')
@endpush

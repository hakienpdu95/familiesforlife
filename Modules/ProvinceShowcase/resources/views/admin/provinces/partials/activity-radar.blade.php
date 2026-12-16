@php
    $campaign = $radar['campaign'];
    $kpi = $radar['kpi'];
    $months = $radar['months'];
    $quarters = $radar['quarters'];
    $windowYear = $campaign?->year ?? now()->year;
    $level = function (int $n, int $max): string {
        if ($n === 0) {
            return 'bg-base-200/60 text-transparent';
        }
        $r = $n / $max;

        return match (true) {
            $r > 0.75 => 'bg-primary text-primary-content',
            $r > 0.5 => 'bg-primary/75 text-primary-content',
            $r > 0.25 => 'bg-primary/45 text-base-content',
            default => 'bg-primary/20 text-base-content',
        };
    };
    $stripe = '[background-image:repeating-linear-gradient(135deg,transparent_0_4px,rgb(255_255_255/.35)_4px_7px)]';
    $query = fn (array $extra) => route('backend.provinces.index', array_merge(array_filter([
        'radar_campaign' => request('radar_campaign'),
        'radar_window' => request('radar_window'),
    ]), $extra));
    $daysBadge = fn (?int $d) => $d === null ? 'badge-ghost' : ($d <= 30 ? 'badge-error badge-soft' : ($d <= 90 ? 'badge-warning badge-soft' : 'badge-ghost'));
    $rowsJs = $radar['rows']->map(fn ($r) => ['key' => $r->key, 'name' => \Illuminate\Support\Str::ascii($r->short), 'next' => $r->next_days, 'count' => $r->in_window])->values();
@endphp

@php
    $sel = [
        'regions' => collect((array) request('radar_regions'))->map(fn ($v) => (int) $v)->all(),
        'provinces' => collect((array) request('radar_provinces'))->map(fn ($v) => (int) $v)->all(),
        'statuses' => (array) request('radar_statuses'),
        'tags' => (array) request('radar_tags'),
    ];
    $windowLabels = ['next3' => __('3 tháng tới'), 'next6' => __('6 tháng tới'), 'rolling' => __('12 tháng tới'), 'year' => __('Năm :y', ['y' => $windowYear])];
    $monthText = fn (string $k) => __('T:m/:y', ['m' => (int) substr($k, 5, 2), 'y' => substr($k, 0, 4)]);
    $rangeText = $monthText($radar['from']).' – '.$monthText($radar['to']);
    $statusText = collect($radarOptions['statuses'])->pluck('text', 'value');
    $chips = collect()
        ->merge(collect($sel['regions'])->map(fn ($id) => ['key' => 'radar_regions', 'value' => $id, 'label' => __('Vùng').': '.($regions->firstWhere('id', $id)?->name ?? $id)]))
        ->merge(collect($sel['provinces'])->map(fn ($id) => ['key' => 'radar_provinces', 'value' => $id, 'label' => $radarOptions['provinces']->firstWhere('id', $id)?->name ?? $id]))
        ->merge(collect($sel['statuses'])->map(fn ($v) => ['key' => 'radar_statuses', 'value' => $v, 'label' => __('Trạng thái').': '.($statusText[$v] ?? $v)]))
        ->merge(collect($sel['tags'])->map(fn ($v) => ['key' => 'radar_tags', 'value' => $v, 'label' => __('Loại hình').': '.$v]));
    $without = function (string $key, $value) {
        $q = request()->query();
        $q[$key] = array_values(array_filter((array) ($q[$key] ?? []), fn ($v) => (string) $v !== (string) $value));

        return route('backend.provinces.index', array_filter($q, fn ($v) => $v !== [] && $v !== null)).'#activity-radar';
    };
@endphp

<section id="activity-radar" class="card mb-5 scroll-mt-4 border border-base-200 bg-base-100 shadow-sm"
         x-data="activityRadar({{ Js::from(['rows' => $rowsJs, 'window' => $radar['window'], 'from' => $radar['from'], 'to' => $radar['to']]) }})">
    <header class="flex flex-wrap items-center gap-3 border-b border-base-200 px-4 py-3">
        <div class="mr-auto min-w-0">
            <h2 class="flex items-center gap-2 text-base font-semibold">
                <svg class="size-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
                {{ __('Radar hoạt động các tỉnh thành') }}
            </h2>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-base-content/50">
                <span>{{ $campaign ? $campaign->year.' · '.$campaign->name_vi : __('Tất cả chiến dịch') }}</span>
                <span class="text-base-content/25">|</span>
                <span class="font-medium text-base-content/70">{{ $rangeText }}</span>
                <span>({{ $windowLabels[$radar['window']] ?? __('Tùy chọn') }} · {{ __(':n tháng', ['n' => $months->count()]) }})</span>
                @if($radar['filtered'])<span class="badge badge-primary badge-soft badge-xs">{{ __('Đang lọc') }}</span>@endif
            </p>
        </div>
        <div class="join" role="group" aria-label="{{ __('Độ chi tiết') }}">
            <button type="button" class="btn btn-sm join-item" :class="gran === 'month' ? 'btn-neutral' : 'btn-ghost border-base-300'" @click="gran = 'month'">{{ __('Tháng') }}</button>
            <button type="button" class="btn btn-sm join-item" :class="gran === 'quarter' ? 'btn-neutral' : 'btn-ghost border-base-300'" @click="gran = 'quarter'">{{ __('Quý') }}</button>
        </div>
        <button type="button" class="btn btn-ghost btn-sm gap-1" @click="filtersOpen = !filtersOpen" :class="filtersOpen && 'btn-active'">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h18M6 12h12M10 19h4"/></svg>
            {{ __('Bộ lọc') }}@if($chips->count())<span class="badge badge-primary badge-xs">{{ $chips->count() }}</span>@endif
        </button>
        <button type="button" class="btn btn-ghost btn-sm btn-square" @click="open = !open" :aria-expanded="open" title="{{ __('Thu gọn / mở rộng') }}">
            <svg class="size-4 transition" :class="!open && '-rotate-90'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
    </header>

    <form method="GET" action="{{ route('backend.provinces.index') }}#activity-radar" x-ref="form" x-show="filtersOpen" x-collapse
          class="border-b border-base-200 bg-base-200/30" @radar-submit.window="submit()">
        <input type="hidden" name="radar_window" x-ref="window" value="{{ $radar['window'] }}">
        <input type="hidden" name="radar_from" x-ref="from" value="{{ $radar['window'] === 'custom' ? $radar['from'] : '' }}">
        <input type="hidden" name="radar_to" x-ref="to" value="{{ $radar['window'] === 'custom' ? $radar['to'] : '' }}">
        <div class="grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1.5fr)_repeat(4,minmax(0,1fr))]">
            <label class="form-control min-w-0">
                <span class="label-text mb-1 text-xs font-medium">{{ __('Chiến dịch') }}</span>
                <select name="radar_campaign" x-ref="campaign" class="select select-sm w-full">
                    @foreach($radar['campaigns']->where('activities_count', '>', 0) as $c)
                    <option value="{{ $c->id }}" data-year="{{ $c->year }}" data-count="{{ $c->activities_count }}" data-spotlight="{{ $c->is_spotlight ? 1 : 0 }}" @selected($campaign?->id === $c->id)>{{ $c->year }} · {{ $c->name_vi }}</option>
                    @endforeach
                    <option value="all" @selected(! $campaign)>{{ __('Tất cả chiến dịch') }}</option>
                </select>
            </label>
            <div class="form-control min-w-0">
                <span class="label-text mb-1 text-xs font-medium">{{ __('Khoảng thời gian') }}</span>
                <div class="flex gap-1">
                    <input type="text" x-ref="range" class="input input-sm w-full min-w-0" placeholder="{{ __('Chọn từ tháng – đến tháng') }}" readonly>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-1">
                    @foreach($windowLabels as $key => $label)
                    <button type="button" class="badge badge-sm cursor-pointer {{ $radar['window'] === $key ? 'badge-primary' : 'badge-ghost hover:badge-outline' }}" @click="preset('{{ $key }}')">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            @foreach([
                ['radar_regions', __('Vùng'), $regions->map(fn ($r) => ['value' => $r->id, 'text' => $r->name]), $sel['regions'], __('Mọi vùng')],
                ['radar_provinces', __('Tỉnh/thành tổ chức'), $radarOptions['provinces']->map(fn ($p) => ['value' => $p->id, 'text' => $p->name]), $sel['provinces'], __('Mọi tỉnh/thành')],
                ['radar_statuses', __('Trạng thái'), collect($radarOptions['statuses'])->map(fn ($s) => ['value' => $s['value'], 'text' => $s['text']]), $sel['statuses'], __('Mọi trạng thái')],
                ['radar_tags', __('Loại hình'), $radarOptions['tags']->map(fn ($t) => ['value' => $t, 'text' => $t]), $sel['tags'], __('Mọi loại hình')],
            ] as [$name, $label, $options, $current, $placeholder])
            <label class="form-control min-w-0">
                <span class="label-text mb-1 text-xs font-medium">{{ $label }}</span>
                <select name="{{ $name }}[]" multiple data-radar-multi placeholder="{{ $placeholder }}" class="w-full">
                    @foreach($options as $o)
                    <option value="{{ $o['value'] }}" @selected(in_array((string) $o['value'], array_map('strval', $current), true))>{{ $o['text'] }}</option>
                    @endforeach
                </select>
            </label>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2 px-4 pb-3 text-xs">
            <span class="text-base-content/50">{{ __('Tự áp dụng khi thay đổi.') }}</span>
            <span x-show="loading" x-cloak class="loading loading-spinner loading-xs text-primary"></span>
            <a href="{{ route('backend.provinces.index') }}#activity-radar" class="link link-hover ml-auto text-error">{{ __('Đặt lại bộ lọc radar') }}</a>
        </div>
    </form>

    @if($chips->isNotEmpty())
    <div class="flex flex-wrap items-center gap-1.5 border-b border-base-200 px-4 py-2 text-xs">
        <span class="text-base-content/50">{{ __('Đang lọc:') }}</span>
        @foreach($chips as $chip)
        <a href="{{ $without($chip['key'], $chip['value']) }}" class="badge badge-sm badge-primary badge-soft gap-1 hover:badge-error">{{ $chip['label'] }} ✕</a>
        @endforeach
    </div>
    @endif


    <div class="grid grid-cols-2 divide-base-200 border-b border-base-200 sm:grid-cols-3 xl:grid-cols-6 xl:divide-x">
        @foreach([
            [__('Hoạt động'), $kpi['total'], __(':n tỉnh tham gia', ['n' => $kpi['provinces']]), 'text-base-content'],
            [__('30 ngày tới'), $kpi['next30'], __('đang và sắp diễn ra'), $kpi['next30'] ? 'text-error' : 'text-base-content'],
            [$kpi['next_quarter_label'], $kpi['next_quarter'], __(':label: :n', ['label' => $kpi['this_quarter_label'], 'n' => $kpi['this_quarter']]), 'text-base-content'],
            [__('Cần chốt thông tin'), $kpi['attention'], __('trong :d ngày tới', ['d' => $radar['horizon_days']]), $kpi['attention'] ? 'text-warning' : 'text-success'],
            [__('Sẵn sàng công bố'), $kpi['readiness'].'%', __(':n đã đăng sự kiện', ['n' => $kpi['published']]), $kpi['readiness'] >= 70 ? 'text-success' : ($kpi['readiness'] >= 35 ? 'text-warning' : 'text-error')],
            [__('Chưa xếp lịch tháng'), $kpi['unscheduled'], __('âm lịch, cả năm, chưa rõ'), 'text-base-content'],
        ] as [$label, $value, $sub, $cls])
        <div class="px-4 py-3">
            <p class="truncate text-xs text-base-content/50">{{ $label }}</p>
            <p class="text-2xl font-bold tabular-nums {{ $cls }}">{{ $value }}</p>
            <p class="truncate text-[0.7rem] text-base-content/45">{{ $sub }}</p>
        </div>
        @endforeach
    </div>

    <div x-show="open" x-collapse>
        @if($radar['rows']->isEmpty())
        <p class="px-4 py-10 text-center text-sm text-base-content/50">{{ __('Chưa có hoạt động nào trong phạm vi này.') }}</p>
        @else
        <div class="grid xl:grid-cols-[minmax(0,1fr)_21rem]">
            <div class="min-w-0 border-base-200 xl:border-r">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 pt-3 text-[0.7rem] text-base-content/55">
                    <span class="flex items-center gap-1">{{ __('Ít') }}
                        @foreach(['bg-primary/20', 'bg-primary/45', 'bg-primary/75', 'bg-primary'] as $c)<span class="size-3 rounded-sm {{ $c }}"></span>@endforeach
                        {{ __('Nhiều') }}</span>
                    <span class="flex items-center gap-1"><span class="size-3 rounded-sm bg-primary/45 {{ $stripe }}"></span>{{ __('Có hoạt động dự kiến / theo quý') }}</span>
                    <span class="flex items-center gap-1"><span class="size-3 rounded-sm bg-accent/25 ring-1 ring-accent"></span>{{ __('Tháng/quý hiện tại') }}</span>
                    <label class="ml-auto flex items-center gap-1.5">
                        {{ __('Sắp xếp') }}
                        <select class="select select-xs w-auto" x-model="sort">
                            <option value="soon">{{ __('Sắp diễn ra trước') }}</option>
                            <option value="count">{{ __('Nhiều hoạt động') }}</option>
                            <option value="name">{{ __('Tên A–Z') }}</option>
                        </select>
                    </label>
                </div>

                @foreach(['month' => [$months, 'cells', $radar['max_cell'], $radar['month_totals'], $radar['max_month_total']], 'quarter' => [$quarters, 'qcells', $radar['max_q'], $radar['quarter_totals'], max(1, (int) $radar['quarter_totals']->max('n'))]] as $gran => [$periods, $field, $max, $totals, $maxTotal])
                @php $cols = 'grid-template-columns: minmax(8.5rem, 11rem) repeat('.$periods->count().', minmax(2.1rem, 1fr)) 2.75rem 5.5rem'; @endphp
                <div x-show="gran === '{{ $gran }}'" @if($gran === 'quarter') x-cloak @endif class="overflow-x-auto px-4 pb-4 pt-2">
                    <div class="min-w-[640px]">
                        <div class="grid items-end gap-1" style="{{ $cols }}">
                            <span></span>
                            @foreach($periods as $p)
                            @php $t = $totals[$p->key]; @endphp
                            <div class="flex h-10 flex-col justify-end" title="{{ __(':n hoạt động', ['n' => $t['n']]) }}">
                                <span class="text-center text-[0.6rem] tabular-nums text-base-content/50">{{ $t['n'] ?: '' }}</span>
                                <span class="mx-auto w-3/5 rounded-t {{ $p->is_current ? 'bg-accent' : 'bg-base-content/20' }}" style="height: {{ $t['n'] ? max(3, round($t['n'] / $maxTotal * 28)) : 0 }}px"></span>
                            </div>
                            @endforeach
                            <span></span><span></span>
                        </div>
                        @if($gran === 'month')
                        <div class="grid gap-1" style="{{ $cols }}">
                            <span></span>
                            @foreach($quarters as $q)
                            <span class="truncate border-t-2 pt-0.5 text-center text-[0.6rem] font-medium {{ $q->is_current ? 'border-accent text-accent' : 'border-base-300 text-base-content/45' }}" style="grid-column: span {{ $q->span }}">{{ $q->label }}</span>
                            @endforeach
                            <span></span><span></span>
                        </div>
                        @endif
                        <div class="mb-1 grid gap-1 border-b border-base-200 pb-1 text-[0.65rem] font-semibold text-base-content/60" style="{{ $cols }}">
                            <span>{{ __('Tỉnh/thành') }}</span>
                            @foreach($periods as $p)
                            <span class="text-center {{ ($p->is_current ?? false) ? 'text-accent' : '' }} {{ ($p->is_past ?? false) ? 'opacity-50' : '' }}">{{ $p->label }}{{ ($p->partial ?? false) ? '*' : '' }}</span>
                            @endforeach
                            <span class="text-center">{{ __('Tổng') }}</span>
                            <span class="text-right">{{ __('Kế tiếp') }}</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            @foreach($radar['rows'] as $r)
                            <div class="grid items-center gap-1 rounded-md hover:bg-base-200/50" style="{{ $cols }}" :style="{ order: rank(@js($r->key)) }">
                                <div class="min-w-0 pr-1">
                                    @if($r->url)
                                    <a href="{{ $r->url }}" class="block truncate text-xs font-medium hover:text-primary hover:underline" title="{{ $r->name }}">{{ $r->short }}</a>
                                    @else
                                    <span class="block truncate text-xs font-medium" title="{{ $r->name }}">{{ $r->short }}</span>
                                    @endif
                                    <span class="mt-0.5 flex items-center gap-1" title="{{ __('Sẵn sàng công bố :p%', ['p' => $r->readiness]) }}">
                                        <span class="h-1 w-12 overflow-hidden rounded-full bg-base-200"><span class="block h-full {{ $r->readiness >= 70 ? 'bg-success' : ($r->readiness >= 35 ? 'bg-warning' : 'bg-error/70') }}" style="width: {{ max(4, $r->readiness) }}%"></span></span>
                                        <span class="text-[0.6rem] tabular-nums text-base-content/40">{{ $r->readiness }}%</span>
                                    </span>
                                </div>
                                @foreach($periods as $p)
                                @php
                                    $c = $r->{$field}[$p->key];
                                    $tip = $c['n'] ? $r->short.' · '.$p->label.': '.implode(' | ', $c['titles']).($c['more'] ? ' (+'.$c['more'].')' : '') : $r->short.' · '.$p->label.': '.__('không có');
                                    $fuzzyOnly = $c['n'] && $c['fuzzy'] === $c['n'];
                                @endphp
                                @if($c['n'] && $r->url)
                                <a href="{{ $r->url }}&period={{ $p->key }}" title="{{ $tip }}"
                                   class="flex h-7 items-center justify-center rounded text-[0.7rem] font-semibold tabular-nums transition hover:scale-110 hover:shadow {{ $level($c['n'], $max) }} {{ $c['fuzzy'] ? $stripe : '' }} {{ $fuzzyOnly ? 'opacity-80' : '' }} {{ ($p->is_current ?? false) ? 'ring-2 ring-accent' : '' }} {{ ($p->is_past ?? false) ? 'opacity-50' : '' }}">{{ $c['n'] }}</a>
                                @else
                                <span title="{{ $tip }}" class="flex h-7 items-center justify-center rounded text-[0.7rem] tabular-nums {{ $level($c['n'], $max) }} {{ ($p->is_current ?? false) ? '!bg-accent/10' : '' }}">{{ $c['n'] ?: '' }}</span>
                                @endif
                                @endforeach
                                <span class="text-center text-xs font-semibold tabular-nums" title="{{ __(':w trong khung, :t tổng, :o ngoài khung/chưa xếp lịch', ['w' => $r->in_window, 't' => $r->total, 'o' => $r->outside]) }}">{{ $r->in_window }}@if($r->outside)<span class="font-normal text-base-content/40">+{{ $r->outside }}</span>@endif</span>
                                <span class="text-right">
                                    @if($r->next_days !== null)
                                    <span class="badge badge-xs whitespace-nowrap {{ $daysBadge($r->next_days) }}" title="{{ $r->next_title }} — {{ $r->next_time }}">{{ __(':d ngày', ['d' => $r->next_days]) }}</span>
                                    @else
                                    <span class="text-[0.65rem] text-base-content/30">—</span>
                                    @endif
                                </span>
                            </div>
                            @endforeach
                        </div>
                        @if($gran === 'quarter' && $quarters->contains('partial', true))
                        <p class="mt-2 text-[0.65rem] text-base-content/45">* {{ __('Quý chỉ có một phần nằm trong khung 12 tháng.') }}</p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            <aside class="min-w-0 border-t border-base-200 xl:border-t-0" x-data="{ tab: 'upcoming' }">
                <div role="tablist" class="tabs tabs-border px-2">
                    <button type="button" role="tab" class="tab text-xs" :class="tab === 'upcoming' && 'tab-active'" @click="tab = 'upcoming'">{{ __('Sắp diễn ra') }} <span class="badge badge-ghost badge-xs ml-1">{{ $radar['upcoming']->count() }}</span></button>
                    <button type="button" role="tab" class="tab text-xs" :class="tab === 'attention' && 'tab-active'" @click="tab = 'attention'">{{ __('Cần chốt') }} <span class="badge badge-xs ml-1 {{ $kpi['attention'] ? 'badge-warning' : 'badge-ghost' }}">{{ $kpi['attention'] }}</span></button>
                </div>
                @foreach(['upcoming' => $radar['upcoming'], 'attention' => $radar['attention']->take(8)] as $tab => $list)
                <ol x-show="tab === '{{ $tab }}'" @if($tab !== 'upcoming') x-cloak @endif class="max-h-[26rem] divide-y divide-base-200 overflow-y-auto">
                    @forelse($list as $item)
                    <li>
                        <a @if($item->url) href="{{ $item->url }}" @endif class="flex gap-3 px-4 py-2.5 hover:bg-base-200/50">
                            <span class="flex w-11 shrink-0 flex-col items-center rounded-lg py-1 leading-none {{ $item->ongoing ? 'bg-success/15 text-success' : ($item->days <= 30 ? 'bg-error/10 text-error' : 'bg-base-200 text-base-content/70') }}">
                                @if($item->ongoing)
                                <span class="py-1 text-[0.6rem] font-semibold uppercase">{{ __('Đang') }}</span>
                                @else
                                <span class="text-[0.55rem] uppercase opacity-70">{{ $item->exact ? __('Th:m', ['m' => $item->start->month]) : __('tháng') }}</span>
                                <span class="text-base font-bold tabular-nums">{{ $item->exact ? $item->start->format('d') : $item->start->format('m') }}</span>
                                <span class="text-[0.55rem] opacity-70">{{ $item->start->format('Y') }}</span>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="line-clamp-2 text-xs font-medium leading-snug">{{ $item->title }}</span>
                                <span class="mt-0.5 block truncate text-[0.7rem] text-base-content/50">{{ $item->province }} · {{ $item->time }}</span>
                                <span class="mt-1 flex flex-wrap gap-1">
                                    @if(! $item->ongoing)<span class="badge badge-xs {{ $daysBadge($item->days) }}">{{ __('còn :d ngày', ['d' => $item->days]) }}</span>@endif
                                    @if($item->abroad)<span class="badge badge-secondary badge-soft badge-xs">{{ $item->venue }}</span>@endif
                                    @foreach($item->reasons ?? [] as $reason)<span class="badge badge-warning badge-soft badge-xs">{{ $reason }}</span>@endforeach
                                </span>
                            </span>
                        </a>
                    </li>
                    @empty
                    <li class="px-4 py-8 text-center text-xs text-base-content/50">{{ $tab === 'upcoming' ? __('Không có hoạt động trong :d ngày tới.', ['d' => $radar['horizon_days']]) : __('Các hoạt động sắp tới đều đã đủ ngày và địa điểm.') }}</li>
                    @endforelse
                    @if($tab === 'attention' && $radar['attention']->count() > 8)
                    <li class="px-4 py-2 text-center text-xs text-base-content/50">{{ __('và :n hoạt động khác', ['n' => $radar['attention']->count() - 8]) }}</li>
                    @endif
                </ol>
                @endforeach
            </aside>
        </div>
        @endif
    </div>
</section>

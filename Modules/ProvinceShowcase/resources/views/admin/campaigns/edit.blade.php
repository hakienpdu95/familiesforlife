@extends('layouts.backend')
@section('title', $campaign ? __('Chiến dịch :year — :province', ['year' => $campaign->year, 'province' => $province->name]) : __('Chiến dịch mới — :province', ['province' => $province->name]))

@section('content')
@php
    $defaults = \Modules\ProvinceShowcase\Models\ProvinceCampaign::defaultPalette();
    $stats = collect(old('stats', $campaign?->stats ?? []))->filter(fn ($r) => is_array($r))->values()->all();
    $milestones = collect(old('milestones', $campaign?->milestones ?? []))
        ->filter(fn ($r) => is_array($r))
        ->map(fn ($r) => array_merge($r, ['is_tentative' => (bool) ($r['is_tentative'] ?? false)]))
        ->values()->all();
    $fieldKeys = ['year', 'badge', 'name_vi', 'name_en', 'theme_vi', 'theme_en', 'intro', 'legal_reference', 'legal_url', 'directing_agencies', 'source_note'];
    $fields = collect($fieldKeys)->mapWithKeys(fn ($k) => [$k => (string) old($k, $campaign?->{$k} ?? '')])->all();
    $fields['year'] = (string) old('year', $campaign?->year ?? max(now()->year + 1, (int) $campaigns->max('year') + 1));
    $fields['starts_on'] = (string) old('starts_on', $campaign?->starts_on?->toDateString() ?? '');
    $fields['ends_on'] = (string) old('ends_on', $campaign?->ends_on?->toDateString() ?? '');
    $sectionMap = [
        'general' => ['year', 'badge', 'name_vi', 'name_en', 'theme_vi', 'theme_en', 'intro', 'starts_on', 'ends_on'],
        'logo' => ['logo', 'remove_logo'],
        'palette' => ['palette'],
        'stats' => ['stats'],
        'milestones' => ['milestones'],
        'legal' => ['legal_reference', 'legal_url', 'directing_agencies', 'source_note'],
    ];
    $errorRoots = collect($errors->keys())->map(fn ($k) => \Illuminate\Support\Str::before($k, '.'))->unique();
    $errorSections = collect($sectionMap)->filter(fn ($keys) => $errorRoots->intersect($keys)->isNotEmpty())->keys()->values()->all();
    $sections = [
        'general' => [__('Thông tin chung'), 'M4 6h16M4 12h16M4 18h10'],
        'logo' => [__('Logo chính thức'), 'M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
        'palette' => [__('Bảng màu'), 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.3M11 7.3l1.6-1.6a2 2 0 012.8 0l2.9 2.8a2 2 0 010 2.9L11 18.7'],
        'stats' => [__('Số liệu nổi bật'), 'M9 19V6l2-2 2 2v13M5 19v-6l2-2 2 2v6m6 0v-9l2-2 2 2v9'],
        'milestones' => [__('Mốc sự kiện'), 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        'legal' => [__('Nguồn & căn cứ'), 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z'],
    ];
    $paletteLabels = [
        'primary' => [__('Màu chính'), __('Nút bấm, chữ chính')],
        'secondary' => [__('Màu phụ'), __('Sóng trang trí')],
        'accent' => [__('Màu nhấn'), __('Chủ đề, mốc đang diễn ra')],
        'highlight' => [__('Màu sáng'), __('Lớp sóng trên cùng')],
        'surface' => [__('Màu nền'), __('Nền cột thông tin')],
    ];
    $suggestions = $campaigns->flatMap(fn ($c) => $c->milestones ?? [])->merge($milestones);
    $venueOptions = $suggestions->pluck('venue')->filter()->unique()->sort()->values();
    $hostOptions = $suggestions->pluck('host')->filter()->unique()->sort()->values();
    $isSpotlight = (bool) old('is_spotlight', $campaign?->is_spotlight);
@endphp

<div class="pb-20 xl:pb-0"
     x-data="campaignEditPage({{ Js::from([
        'fields' => $fields,
        'palette' => old('palette', $campaign?->palette ?? []),
        'defaults' => $defaults,
        'stats' => $stats,
        'milestones' => $milestones,
        'minContrast' => $minContrast,
        'logo' => $campaign?->logoUrl(),
        'today' => now()->toDateString(),
        'upcomingLimit' => (int) config('provinceshowcase.campaign_upcoming_milestones', 3),
        'errorSections' => $errorSections,
        'spotlight' => $isSpotlight,
        'picker' => $campaignList->map(fn ($c) => [
            'value' => route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $c->id]),
            'year' => $c->year,
            'name' => $c->name,
            'spotlight' => $c->is_spotlight,
            'running' => $c->is_running,
        ])->values(),
        'pickerCurrent' => $campaign ? route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $campaign->id]) : null,
        'pickerLabels' => ['spotlight' => __('Tâm điểm'), 'running' => __('Đang diễn ra'), 'new' => __('Chiến dịch mới (chưa lưu)')],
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

    @include('provinceshowcase::admin.partials.province-hub', ['active' => 'campaign'])

    @php
        $currentIndex = $campaign ? $campaignList->search(fn ($c) => $c->id === $campaign->id) : false;
        $newer = $currentIndex !== false && $currentIndex > 0 ? $campaignList[$currentIndex - 1] : null;
        $older = $currentIndex !== false ? $campaignList->get($currentIndex + 1) : $campaignList->first();
    @endphp
    <div class="card bg-base-100 shadow-sm border border-base-200 mb-5">
        <div class="card-body flex-row flex-wrap items-center gap-3 p-3">
            <div class="flex items-center gap-1">
                <a @if($older) href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $older->id]) }}" @endif
                   class="btn btn-ghost btn-sm btn-square {{ $older ? '' : 'btn-disabled' }}" title="{{ $older ? __('Chiến dịch :year', ['year' => $older->year]) : __('Không có chiến dịch cũ hơn') }}">‹</a>
                <div class="w-72 max-w-[60vw]">
                    <select x-ref="campaignPicker"></select>
                </div>
                <a @if($newer) href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $newer->id]) }}" @endif
                   class="btn btn-ghost btn-sm btn-square {{ $newer ? '' : 'btn-disabled' }}" title="{{ $newer ? __('Chiến dịch :year', ['year' => $newer->year]) : __('Không có chiến dịch mới hơn') }}">›</a>
            </div>
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                @if($campaign)
                    @if($campaign->is_spotlight)
                    <span class="badge badge-success gap-1"><span class="size-1.5 rounded-full bg-current"></span>{{ __('Đang là tâm điểm đăng nhập') }}</span>
                    @endif
                    <form method="POST" action="{{ route('backend.provinces.campaign.spotlight', ['province' => $province, 'campaign' => $campaign->id]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="spotlight" value="{{ $campaign->is_spotlight ? 0 : 1 }}">
                        <button type="submit" class="btn btn-xs {{ $campaign->is_spotlight ? 'btn-ghost text-error' : 'btn-success btn-outline' }}">
                            {{ $campaign->is_spotlight ? __('Gỡ tâm điểm') : __('Chỉ định làm tâm điểm') }}
                        </button>
                    </form>
                    <span class="text-xs text-base-content/40">{{ __('Cập nhật :time', ['time' => format_datetime($campaign->updated_at)]) }}</span>
                @else
                    <span class="badge badge-ghost">{{ __('Đang tạo chiến dịch mới') }}</span>
                @endif
                <span x-show="dirty" x-cloak class="badge badge-warning badge-soft">{{ __('Chưa lưu') }}</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('backend.provinces.edit', ['province' => $province, 'tab' => 'campaigns']) }}" class="btn btn-ghost btn-sm">{{ __('Tất cả (:count)', ['count' => $campaignList->count()]) }}</a>
                @if($campaign)
                <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'new' => 1]) }}" class="btn btn-primary btn-sm">+ {{ __('Chiến dịch mới') }}</a>
                @endif
            </div>
        </div>
    </div>

    @if($spotlight && (int) $spotlight->province_id !== (int) $province->id)
    <div class="alert alert-info alert-soft mb-5 py-2 text-sm">
        <span>{{ __('Tâm điểm hiện tại: :name. Chỉ định chiến dịch ở đây sẽ thay thế tâm điểm đó.', ['name' => $spotlight->name_vi]) }}</span>
    </div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
            <p class="text-xs text-base-content/50">{{ __('Thời gian') }}</p>
            <p class="mt-1 text-sm font-semibold tabular-nums" x-text="periodText()">—</p>
            <p class="text-xs text-base-content/40" x-text="@js(__('Năm')) + ' ' + (f.year || '—')"></p>
        </div>
        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
            <p class="text-xs text-base-content/50">{{ __('Mốc sự kiện') }}</p>
            <p class="mt-1 text-xl font-bold tabular-nums" x-text="counts.all">0</p>
            <p class="text-xs text-base-content/40" x-text="(counts.upcoming + counts.ongoing) + ' ' + @js(__('sắp tới')) + ' · ' + counts.past + ' ' + @js(__('đã qua'))"></p>
        </div>
        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
            <p class="text-xs text-base-content/50">{{ __('Số liệu') }}</p>
            <p class="mt-1 text-xl font-bold tabular-nums"><span x-text="stats.length">0</span><span class="text-sm font-normal text-base-content/40">/4</span></p>
            <p class="text-xs text-base-content/40">{{ __('ô hiển thị') }}</p>
        </div>
        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
            <p class="text-xs text-base-content/50">{{ __('Độ tương phản') }}</p>
            <p class="mt-1 text-xl font-bold tabular-nums" :class="ok(buttonRatio) && ok(surfaceRatio) ? 'text-success' : 'text-error'" x-text="ratioLabel(Math.min(buttonRatio, surfaceRatio))"></p>
            <p class="text-xs text-base-content/40" x-text="@js(__('tối thiểu')) + ' ' + minContrast + ':1'"></p>
        </div>
        <div class="col-span-2 flex items-center gap-3 rounded-xl border border-base-200 bg-base-100 p-3 md:col-span-1">
            <div class="radial-progress text-primary text-xs font-semibold" :style="'--value:' + progress + '; --size:3rem; --thickness:4px'" role="progressbar" :aria-valuenow="progress" x-text="progress + '%'"></div>
            <div>
                <p class="text-xs text-base-content/50">{{ __('Hoàn thiện') }}</p>
                <p class="text-sm font-semibold" x-text="Object.values(checks).filter(Boolean).length + '/6 ' + @js(__('mục'))"></p>
            </div>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-error alert-soft py-3 px-4 mb-5 text-sm">
        <div>
            <p class="font-semibold">{{ __('Có :count lỗi cần kiểm tra:', ['count' => $errors->count()]) }}</p>
            <ul class="mt-1.5 list-disc list-inside space-y-0.5 text-xs opacity-90">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('backend.provinces.campaign.save', $province) }}" enctype="multipart/form-data" novalidate
          id="campaign-form" @submit="submitting()" @input="markDirty()" @change="markDirty()">
        @csrf
        @method('PUT')
        @if($campaign)<input type="hidden" name="campaign_id" value="{{ $campaign->id }}">@endif

        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
            <div class="min-w-0 space-y-5">

                <nav class="sticky top-0 z-20 -mx-1 flex gap-1 overflow-x-auto rounded-xl xl:hidden border border-base-200 bg-base-100/95 p-1 shadow-sm backdrop-blur" aria-label="{{ __('Các phần của biểu mẫu') }}">
                    @foreach($sections as $key => [$label, $icon])
                    <button type="button" @click="go('{{ $key }}')"
                            class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm transition"
                            :class="active === '{{ $key }}' ? 'bg-primary text-primary-content' : 'text-base-content/70 hover:bg-base-200'">
                        <span class="flex size-4 items-center justify-center rounded-full text-[0.6rem]"
                              :class="hasError('{{ $key }}') ? 'bg-error text-error-content' : (checks.{{ $key }} ? 'bg-success text-success-content' : 'border border-current opacity-50')"
                              x-text="hasError('{{ $key }}') ? '!' : (checks.{{ $key }} ? '✓' : '')"></span>
                        {{ $label }}
                    </button>
                    @endforeach
                </nav>

                <section id="sec-general" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['general'][1] }}"/></svg>
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ __('Thông tin chung') }}</h2>
                                <p class="text-xs text-base-content/50">{{ __('Tên gọi, chủ đề và thời gian theo văn bản chính thức.') }}</p>
                            </div>
                        </header>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-[120px_minmax(0,1fr)_minmax(0,1fr)]">
                            <label class="form-control">
                                <span class="label-text text-xs font-medium mb-1">{{ __('Năm') }} <span class="text-error">*</span></span>
                                <input type="number" name="year" min="2000" max="2100" x-model="f.year"
                                       class="input input-bordered input-sm w-full tabular-nums @error('year') input-error @enderror">
                                @error('year')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="form-control">
                                <span class="label-text text-xs font-medium mb-1">{{ __('Thời gian chiến dịch') }}</span>
                                <input type="text" x-ref="period" placeholder="{{ __('Chọn khoảng ngày') }}" readonly
                                       class="input input-bordered input-sm w-full @error('starts_on') input-error @enderror @error('ends_on') input-error @enderror">
                                <input type="hidden" name="starts_on" :value="f.starts_on">
                                <input type="hidden" name="ends_on" :value="f.ends_on">
                                @error('starts_on')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                                @error('ends_on')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="form-control">
                                <span class="label-text text-xs font-medium mb-1">{{ __('Nhãn nhỏ') }}</span>
                                <input type="text" name="badge" maxlength="120" x-model="f.badge" placeholder="{{ __('VD: Năm Du lịch quốc gia 2027') }}"
                                       class="input input-bordered input-sm w-full @error('badge') input-error @enderror">
                                @error('badge')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <div class="overflow-hidden rounded-lg border border-base-200">
                            <div class="grid grid-cols-[90px_minmax(0,1fr)_minmax(0,1fr)] bg-base-200/60 text-xs font-medium text-base-content/60">
                                <span class="px-3 py-2"></span>
                                <span class="px-3 py-2">{{ __('Tiếng Việt') }}</span>
                                <span class="px-3 py-2">{{ __('Tiếng Anh') }}</span>
                            </div>
                            <div class="grid grid-cols-[90px_minmax(0,1fr)_minmax(0,1fr)] items-start gap-y-2 border-t border-base-200 p-2">
                                <span class="px-1 pt-1.5 text-xs font-medium">{{ __('Tên gọi') }} <span class="text-error">*</span></span>
                                <div class="px-1">
                                    <input type="text" name="name_vi" maxlength="255" x-model="f.name_vi" placeholder="{{ __('Năm Du lịch quốc gia - …') }}"
                                           class="input input-bordered input-sm w-full @error('name_vi') input-error @enderror">
                                    @error('name_vi')<span class="mt-1 block text-xs text-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="px-1">
                                    <input type="text" name="name_en" maxlength="255" x-model="f.name_en" placeholder="Visit Viet Nam Year - …"
                                           class="input input-bordered input-sm w-full @error('name_en') input-error @enderror">
                                </div>
                                <span class="px-1 pt-1.5 text-xs font-medium">{{ __('Chủ đề') }}</span>
                                <div class="px-1">
                                    <input type="text" name="theme_vi" maxlength="255" x-model="f.theme_vi"
                                           class="input input-bordered input-sm w-full @error('theme_vi') input-error @enderror">
                                </div>
                                <div class="px-1">
                                    <input type="text" name="theme_en" maxlength="255" x-model="f.theme_en"
                                           class="input input-bordered input-sm w-full @error('theme_en') input-error @enderror">
                                </div>
                            </div>
                        </div>

                        <label class="form-control">
                            <span class="flex items-center justify-between mb-1">
                                <span class="label-text text-xs font-medium">{{ __('Giới thiệu ngắn') }}</span>
                                <span class="text-xs tabular-nums" :class="f.intro.length > 900 ? 'text-warning' : 'text-base-content/40'" x-text="f.intro.length + '/1000'"></span>
                            </span>
                            <textarea name="intro" rows="3" maxlength="1000" x-model="f.intro"
                                      class="textarea textarea-bordered textarea-sm w-full leading-relaxed @error('intro') textarea-error @enderror"></textarea>
                            @error('intro')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>

                <section id="sec-logo" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['logo'][1] }}"/></svg>
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ __('Logo chính thức') }}</h2>
                                <p class="text-xs text-base-content/50">{{ __('Dùng đúng file logo gốc, không dựng lại, không đổi tỷ lệ. PNG nền trong suốt, JPG hoặc WEBP — tối đa 4MB.') }}</p>
                            </div>
                        </header>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-[220px_minmax(0,1fr)]">
                            <div>
                                <p class="mb-1 text-xs font-medium text-base-content/60">{{ __('Đang dùng') }}</p>
                                <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-lg border border-base-300" :style="'background:' + color('surface')">
                                    @if($campaign?->logo)
                                    <img src="{{ $campaign->logoUrl() }}" alt="{{ __('Logo chiến dịch') }}" width="{{ $campaign->logo_width }}" height="{{ $campaign->logo_height }}"
                                         class="h-full w-full object-contain p-3" :class="removeLogo && 'opacity-25 grayscale'">
                                    @else
                                    <span class="px-4 text-center text-xs text-base-content/40">{{ __('Chưa có logo — trang đăng nhập hiển thị tên và chủ đề bằng chữ') }}</span>
                                    @endif
                                </div>
                                @if($campaign?->logo)
                                <p class="mt-1.5 text-xs text-base-content/50 tabular-nums">{{ $campaign->logo_width ?? '?' }}×{{ $campaign->logo_height ?? '?' }} px</p>
                                <label class="mt-1 flex cursor-pointer items-center gap-2 text-xs text-error">
                                    <input type="checkbox" name="remove_logo" value="1" x-model="removeLogo" class="checkbox checkbox-xs checkbox-error">
                                    {{ __('Xoá logo hiện tại') }}
                                </label>
                                @endif
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-medium text-base-content/60">{{ $campaign?->logo ? __('Thay bằng file mới') : __('Tải lên') }}</p>
                                <input type="file" name="logo" x-ref="logo" accept="image/png,image/jpeg,image/webp" class="@error('logo') file-input-error @enderror">
                                @error('logo')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                                <ul class="mt-2 space-y-0.5 text-xs text-base-content/50">
                                    <li>• {{ __('Giữ đúng thứ tự hình ảnh và khoảng an toàn theo bộ nhận diện.') }}</li>
                                    <li>• {{ __('Nên dùng ảnh rộng tối thiểu 1200px để hiển thị sắc nét.') }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="sec-palette" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['palette'][1] }}"/></svg>
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ __('Bảng màu nhận diện') }}</h2>
                                <p class="text-xs text-base-content/50">{{ __('Lấy theo bộ nhận diện chính thức. Màu chính phải đủ tương phản để nút và chữ dễ đọc.') }}</p>
                            </div>
                        </header>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                            @foreach($paletteLabels as $key => [$label, $hint])
                            <div class="overflow-hidden rounded-lg border @error('palette.'.$key) border-error @else border-base-200 @enderror">
                                <label class="relative block h-16 cursor-pointer" :style="'background:' + color('{{ $key }}')">
                                    <input type="color" :value="color('{{ $key }}')" @input="palette.{{ $key }} = $event.target.value"
                                           class="absolute inset-0 h-full w-full cursor-pointer opacity-0" aria-label="{{ $label }}">
                                    <span class="absolute bottom-1 right-1 rounded bg-black/30 px-1 text-[0.6rem] text-white">{{ __('Chọn') }}</span>
                                </label>
                                <div class="p-2">
                                    <p class="text-xs font-semibold">{{ $label }}</p>
                                    <p class="text-[0.7rem] leading-tight text-base-content/50">{{ $hint }}</p>
                                    <input type="text" name="palette[{{ $key }}]" x-model="palette.{{ $key }}" maxlength="7" placeholder="{{ $defaults[$key] }}"
                                           class="input input-bordered input-xs mt-1.5 w-full font-mono" :class="palette.{{ $key }} && !valid(palette.{{ $key }}) && 'input-error'">
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @foreach($paletteLabels as $key => $_)
                            @error('palette.'.$key)<p class="text-xs text-error">{{ $message }}</p>@enderror
                        @endforeach

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="flex items-center gap-3 rounded-lg border border-base-200 p-3">
                                <span class="btn btn-sm pointer-events-none border-0 uppercase" :style="'background:' + color('primary') + ';color:' + buttonText">{{ __('Đăng nhập') }}</span>
                                <div class="text-xs">
                                    <p class="font-medium">{{ __('Chữ trên nút') }}</p>
                                    <p class="font-mono" :class="ok(buttonRatio) ? 'text-success' : 'text-error'" x-text="ratioLabel(buttonRatio) + (ok(buttonRatio) ? ' ✓' : ' ✗')"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 rounded-lg border border-base-200 p-3">
                                <span class="rounded px-3 py-1.5 text-sm font-semibold" :style="'background:' + color('surface') + ';color:' + color('primary')">Aa</span>
                                <div class="text-xs">
                                    <p class="font-medium">{{ __('Chữ chính trên nền') }}</p>
                                    <p class="font-mono" :class="ok(surfaceRatio) ? 'text-success' : 'text-error'" x-text="ratioLabel(surfaceRatio) + (ok(surfaceRatio) ? ' ✓' : ' ✗')"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="sec-stats" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['stats'][1] }}"/></svg>
                                </span>
                                <div>
                                    <h2 class="font-semibold">{{ __('Số liệu nổi bật') }}</h2>
                                    <p class="text-xs text-base-content/50">{{ __('Tối đa 4 ô. Ghi rõ là số ước đạt hay mục tiêu, đúng như văn bản gốc.') }}</p>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary btn-outline" @click="addStat()" :disabled="stats.length >= 4">+ {{ __('Thêm số liệu') }}</button>
                        </header>
                        @error('stats')<p class="text-xs text-error">{{ $message }}</p>@enderror

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <template x-for="(s, i) in stats" :key="s._k">
                                <div class="rounded-lg border border-base-200 p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="join">
                                            <input type="radio" class="join-item btn btn-xs" :name="'stats[' + i + '][kind]'" value="actual" x-model="s.kind" aria-label="{{ __('Ước đạt') }}">
                                            <input type="radio" class="join-item btn btn-xs" :name="'stats[' + i + '][kind]'" value="target" x-model="s.kind" aria-label="{{ __('Mục tiêu') }}">
                                        </div>
                                        <div class="flex">
                                            <button type="button" class="btn btn-ghost btn-xs btn-square" @click="move(stats, i, -1)" :disabled="i === 0" aria-label="{{ __('Lên') }}">←</button>
                                            <button type="button" class="btn btn-ghost btn-xs btn-square" @click="move(stats, i, 1)" :disabled="i === stats.length - 1" aria-label="{{ __('Xuống') }}">→</button>
                                            <button type="button" class="btn btn-ghost btn-xs btn-square text-error" @click="removeStat(i)" aria-label="{{ __('Xoá') }}">✕</button>
                                        </div>
                                    </div>
                                    <input type="text" :name="'stats[' + i + '][value]'" x-model="s.value" maxlength="40" placeholder="{{ __('VD: 12–13,5 triệu') }}"
                                           class="input input-bordered input-sm w-full text-lg font-bold" :class="!s.value && 'input-warning'">
                                    <input type="text" :name="'stats[' + i + '][label]'" x-model="s.label" maxlength="80" placeholder="{{ __('Nhãn — VD: Lượt khách năm 2027') }}"
                                           class="input input-bordered input-sm w-full" :class="!s.label && 'input-warning'">
                                </div>
                            </template>
                            <button type="button" x-show="stats.length < 4" @click="addStat()"
                                    class="flex min-h-32 items-center justify-center rounded-lg border-2 border-dashed border-base-300 text-sm text-base-content/50 hover:border-primary hover:text-primary">
                                + {{ __('Thêm số liệu') }}
                            </button>
                        </div>
                    </div>
                </section>

                <section id="sec-milestones" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['milestones'][1] }}"/></svg>
                                </span>
                                <div>
                                    <h2 class="font-semibold">{{ __('Mốc sự kiện') }}</h2>
                                    <p class="text-xs text-base-content/50">{{ __('Trang đăng nhập tự chọn 3 mốc sắp tới theo ngày hiện tại. Mốc chỉ có quý/tháng: chọn cả kỳ và điền "Nhãn ngày".') }}</p>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary" @click="addMilestone()" :disabled="milestones.length >= 40">+ {{ __('Thêm mốc') }}</button>
                        </header>
                        @error('milestones')<p class="text-xs text-error">{{ $message }}</p>@enderror

                        <div class="flex flex-wrap items-center gap-2 rounded-lg bg-base-200/50 p-2">
                            <label class="input input-sm input-bordered flex min-w-48 flex-1 items-center gap-2 bg-base-100">
                                <svg class="size-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="search" x-model="msSearch" @input.stop @change.stop placeholder="{{ __('Tìm tên, địa điểm, cơ quan…') }}" class="grow">
                            </label>
                            <div class="w-44" @change.stop>
                                <select x-ref="msFilter">
                                    <option value="all">{{ __('Tất cả mốc') }}</option>
                                    <option value="upcoming">{{ __('Sắp tới & đang diễn ra') }}</option>
                                    <option value="past">{{ __('Đã qua') }}</option>
                                    <option value="tentative">{{ __('Dự kiến') }}</option>
                                    <option value="draft">{{ __('Thiếu ngày') }}</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" class="btn btn-ghost btn-xs" @click="sortMilestones()">{{ __('Sắp theo ngày') }}</button>
                                <button type="button" class="btn btn-ghost btn-xs" @click="toggleAll(true)">{{ __('Mở hết') }}</button>
                                <button type="button" class="btn btn-ghost btn-xs" @click="toggleAll(false)">{{ __('Thu gọn') }}</button>
                            </div>
                            <span class="ml-auto text-xs text-base-content/50 tabular-nums" x-text="visibleCount + '/' + counts.all"></span>
                        </div>

                        <div class="space-y-2" x-ref="msList">
                            <template x-for="(m, i) in milestones" :key="m._k">
                                <div x-show="matches(m)" class="rounded-lg border transition"
                                     :class="m._open ? 'border-primary/40 shadow-sm' : (status(m) === 'draft' ? 'border-error/40' : 'border-base-200 hover:border-base-300')">
                                    <div class="flex cursor-pointer items-center gap-3 px-3 py-2.5" @click="m._open = !m._open">
                                        <span class="size-2 shrink-0 rounded-full"
                                              :class="{ 'bg-success': status(m) === 'ongoing', 'bg-info': status(m) === 'upcoming', 'bg-base-300': status(m) === 'past', 'bg-error': status(m) === 'draft' }"></span>
                                        <span class="hidden w-36 shrink-0 text-xs font-semibold tabular-nums sm:block" :class="status(m) === 'past' && 'text-base-content/40'" x-text="dateText(m)"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold tabular-nums sm:hidden" x-text="dateText(m) + ' · ' + statusLabel(m)"></span>
                                            <span class="block truncate text-sm font-medium" :class="status(m) === 'past' && 'text-base-content/50'" x-text="m.title || @js(__('Chưa đặt tên'))"></span>
                                            <span class="block truncate text-xs text-base-content/50" x-text="[m.venue, m.host].filter(Boolean).join(' · ')"></span>
                                        </span>
                                        <span x-show="m.is_tentative" class="badge badge-outline badge-sm hidden sm:inline-flex">{{ __('Dự kiến') }}</span>
                                        <span class="badge badge-sm hidden sm:inline-flex" :class="statusClass(m)" x-text="statusLabel(m)"></span>
                                        <svg class="size-4 shrink-0 opacity-40 transition" :class="m._open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <div x-show="m._open" class="space-y-3 border-t border-base-200 px-3 py-3">
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_200px]">
                                            <label class="form-control">
                                                <span class="label-text text-xs font-medium mb-1">{{ __('Thời gian') }} <span class="text-error">*</span></span>
                                                <input type="text" readonly placeholder="{{ __('Chọn ngày hoặc khoảng ngày') }}" x-init="milestonePicker($el, m)"
                                                       class="input input-bordered input-sm w-full" :class="!m.starts_on && 'input-error'">
                                                <input type="hidden" :name="'milestones[' + i + '][starts_on]'" :value="m.starts_on">
                                                <input type="hidden" :name="'milestones[' + i + '][ends_on]'" :value="m.ends_on">
                                            </label>
                                            <label class="form-control">
                                                <span class="label-text text-xs font-medium mb-1">{{ __('Nhãn ngày (tuỳ chọn)') }}</span>
                                                <input type="text" :name="'milestones[' + i + '][date_label]'" x-model="m.date_label" maxlength="60" placeholder="{{ __('VD: Quý IV/2026') }}"
                                                       class="input input-bordered input-sm w-full">
                                            </label>
                                        </div>
                                        <label class="form-control">
                                            <span class="label-text text-xs font-medium mb-1">{{ __('Tên hoạt động') }} <span class="text-error">*</span></span>
                                            <input type="text" :name="'milestones[' + i + '][title]'" x-model="m.title" maxlength="255"
                                                   class="input input-bordered input-sm w-full" :class="!m.title && 'input-error'">
                                        </label>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="form-control">
                                                <span class="label-text text-xs font-medium mb-1">{{ __('Địa điểm') }}</span>
                                                <input type="text" :name="'milestones[' + i + '][venue]'" x-model="m.venue" maxlength="255" list="campaign-venues"
                                                       class="input input-bordered input-sm w-full">
                                            </label>
                                            <label class="form-control">
                                                <span class="label-text text-xs font-medium mb-1">{{ __('Cơ quan chủ trì') }}</span>
                                                <input type="text" :name="'milestones[' + i + '][host]'" x-model="m.host" maxlength="255" list="campaign-hosts"
                                                       class="input input-bordered input-sm w-full">
                                            </label>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                                <input type="checkbox" :name="'milestones[' + i + '][is_tentative]'" value="1" x-model="m.is_tentative" class="toggle toggle-sm toggle-warning">
                                                {{ __('Thời gian dự kiến') }}
                                            </label>
                                            <div class="flex gap-1">
                                                <button type="button" class="btn btn-ghost btn-xs" @click="duplicateMilestone(i)">{{ __('Nhân bản') }}</button>
                                                <button type="button" class="btn btn-ghost btn-xs text-error" @click="removeMilestone(i)">{{ __('Xoá mốc') }}</button>
                                                <button type="button" class="btn btn-ghost btn-xs" @click="m._open = false">{{ __('Thu gọn') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="!milestones.length" class="rounded-lg border-2 border-dashed border-base-300 py-10 text-center text-sm text-base-content/50">
                                {{ __('Chưa có mốc sự kiện.') }}
                                <button type="button" class="link link-primary" @click="addMilestone()">{{ __('Thêm mốc đầu tiên') }}</button>
                            </div>
                            <p x-show="milestones.length && !visibleCount" class="py-6 text-center text-sm text-base-content/50">{{ __('Không có mốc phù hợp bộ lọc.') }}</p>
                        </div>
                        <datalist id="campaign-venues">@foreach($venueOptions as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                        <datalist id="campaign-hosts">@foreach($hostOptions as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                    </div>
                </section>

                <section id="sec-legal" class="scroll-mt-20 card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-5 space-y-4">
                        <header class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sections['legal'][1] }}"/></svg>
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ __('Nguồn & căn cứ pháp lý') }}</h2>
                                <p class="text-xs text-base-content/50">{{ __('Chỉ ghi số hiệu văn bản khi đã có bản chính thức. Không tự điền số, ngày còn trống trong dự thảo.') }}</p>
                            </div>
                        </header>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                            <label class="form-control">
                                <span class="label-text text-xs font-medium mb-1">{{ __('Căn cứ') }}</span>
                                <input type="text" name="legal_reference" maxlength="500" x-model="f.legal_reference"
                                       class="input input-bordered input-sm w-full @error('legal_reference') input-error @enderror">
                                @error('legal_reference')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="form-control">
                                <span class="label-text text-xs font-medium mb-1">{{ __('Link văn bản') }}</span>
                                <input type="url" name="legal_url" maxlength="500" x-model="f.legal_url" placeholder="https://..."
                                       class="input input-bordered input-sm w-full @error('legal_url') input-error @enderror">
                                @error('legal_url')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <div class="form-control">
                            <span class="label-text text-xs font-medium mb-1">{{ __('Cơ quan chỉ đạo') }}</span>
                            <input type="text" name="directing_agencies" x-ref="agencies" value="{{ $fields['directing_agencies'] }}"
                                   class="input input-bordered input-sm w-full @error('directing_agencies') input-error @enderror">
                            @error('directing_agencies')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                        </div>
                        <label class="form-control">
                            <span class="label-text text-xs font-medium mb-1">{{ __('Ghi chú nguồn số liệu') }}</span>
                            <input type="text" name="source_note" maxlength="500" x-model="f.source_note"
                                   class="input input-bordered input-sm w-full @error('source_note') input-error @enderror">
                            @error('source_note')<span class="mt-1 text-xs text-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>
            </div>

            <aside class="space-y-4 xl:sticky xl:top-4">
                <div class="card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-4 space-y-3">
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition"
                               :class="spotlight ? 'border-success bg-success/5' : 'border-base-200'">
                            <input type="hidden" name="is_spotlight" value="0">
                            <input type="checkbox" name="is_spotlight" value="1" x-model="spotlight" class="toggle toggle-success toggle-sm mt-0.5">
                            <span>
                                <span class="block text-sm font-semibold">{{ __('Tâm điểm trang đăng nhập') }}</span>
                                <span class="block text-xs text-base-content/50">{{ __('Chỉ một chiến dịch được làm tâm điểm. Bật ở đây sẽ tự gỡ chiến dịch đang là tâm điểm.') }}</span>
                            </span>
                        </label>

                        <ul class="space-y-1">
                            @foreach($sections as $key => [$label, $icon])
                            <li>
                                <button type="button" @click="go('{{ $key }}')" class="flex w-full items-center gap-2 rounded-md px-2 py-1 text-left text-sm transition"
                                        :class="active === '{{ $key }}' ? 'bg-primary/10 font-medium text-primary' : 'hover:bg-base-200'">
                                    <span class="flex size-4 items-center justify-center rounded-full text-[0.6rem]"
                                          :class="hasError('{{ $key }}') ? 'bg-error text-error-content' : (checks.{{ $key }} ? 'bg-success text-success-content' : 'border border-base-300')"
                                          x-text="hasError('{{ $key }}') ? '!' : (checks.{{ $key }} ? '✓' : '')"></span>
                                    <span class="flex-1" :class="!checks.{{ $key }} && active !== '{{ $key }}' && 'text-base-content/60'">{{ $label }}</span>
                                    <span x-show="'{{ $key }}' === 'milestones'" class="text-xs tabular-nums text-base-content/40" x-text="counts.all"></span>
                                </button>
                            </li>
                            @endforeach
                        </ul>
                        <progress class="progress progress-primary w-full" :value="progress" max="100"></progress>

                        <div class="flex gap-2">
                            <a href="{{ route('backend.provinces.index') }}" class="btn btn-ghost btn-sm flex-1">{{ __('Hủy') }}</a>
                            <button type="submit" class="btn btn-primary btn-sm flex-1 gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                {{ $campaign ? __('Lưu thay đổi') : __('Tạo chiến dịch') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card bg-base-100 shadow-sm border border-base-200">
                    <div class="card-body p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wide text-base-content/40">{{ __('Xem trước trang đăng nhập') }}</p>
                            <span class="text-[0.65rem] text-base-content/40">{{ __('cập nhật trực tiếp') }}</span>
                        </div>
                        <div class="relative overflow-hidden rounded-xl border border-base-200 p-4 pb-10 text-[0.7rem]"
                             :style="'background:' + color('surface') + ';color:' + color('primary')">
                            <span x-show="f.badge" class="inline-flex items-center gap-1 rounded-full bg-white/80 px-2 py-0.5 text-[0.6rem] font-semibold uppercase">
                                <span class="size-1 rounded-full" :style="'background:' + color('accent')"></span>
                                <span x-text="f.badge"></span>
                            </span>
                            <template x-if="showLogo">
                                <img :src="logoPreview" alt="" class="mt-2 h-16 w-auto max-w-full object-contain object-left">
                            </template>
                            <template x-if="!showLogo">
                                <div class="mt-2">
                                    <p class="text-sm font-bold leading-tight" x-text="displayName"></p>
                                    <p x-show="f.theme_vi" class="mt-1 font-semibold italic" :style="'color:' + color('accent')" x-text="'“' + f.theme_vi + '”'"></p>
                                </div>
                            </template>
                            <div x-show="stats.length" class="mt-3 grid gap-1.5" :style="'grid-template-columns: repeat(' + Math.max(stats.length, 1) + ', minmax(0,1fr))'">
                                <template x-for="s in stats" :key="'p' + s._k">
                                    <div class="rounded bg-white/80 px-1.5 py-1">
                                        <p class="text-[0.5rem] uppercase opacity-75" x-text="s.kind === 'target' ? @js(__('Mục tiêu')) : @js(__('Ước đạt'))"></p>
                                        <p class="truncate text-xs font-bold" x-text="s.value || '—'"></p>
                                        <p class="truncate text-[0.55rem] opacity-80" x-text="s.label"></p>
                                    </div>
                                </template>
                            </div>
                            <div x-show="previewMilestones.length" class="mt-3">
                                <p class="text-[0.55rem] font-bold uppercase tracking-widest">{{ __('Sự kiện sắp tới') }}</p>
                                <ol class="mt-1.5 space-y-1.5 border-l-2 pl-2.5" :style="'border-color:' + color('accent') + '66'">
                                    <template x-for="m in previewMilestones" :key="'pm' + m._k">
                                        <li>
                                            <p class="text-[0.6rem] font-semibold" x-text="dateText(m) + (m.is_tentative ? ' · ' + @js(__('Dự kiến')) : '')"></p>
                                            <p class="truncate font-semibold" x-text="m.title"></p>
                                        </li>
                                    </template>
                                </ol>
                            </div>
                            <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-6 w-full" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M0 70 C240 20 480 110 720 70 S1200 20 1440 60 V120 H0Z" :fill="color('highlight')" opacity=".35"/>
                                <path d="M0 85 C260 45 520 120 780 85 S1220 50 1440 80 V120 H0Z" :fill="color('secondary')" opacity=".55"/>
                                <path d="M0 100 C300 75 560 120 840 100 S1240 80 1440 98 V120 H0Z" :fill="color('primary')"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 flex items-center gap-3 border-t border-base-200 bg-base-100/95 px-4 py-2.5 backdrop-blur xl:hidden">
            <div class="radial-progress text-primary text-[0.6rem] font-semibold" :style="'--value:' + progress + '; --size:2.25rem; --thickness:3px'" x-text="progress + '%'"></div>
            <span x-show="dirty" x-cloak class="text-xs text-warning">{{ __('Chưa lưu') }}</span>
            <button type="submit" class="btn btn-primary btn-sm ml-auto">{{ $campaign ? __('Lưu thay đổi') : __('Tạo chiến dịch') }}</button>
        </div>
    </form>

    @if($campaign)
    <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-error/30 bg-error/5 p-4">
        <div>
            <p class="text-sm font-semibold text-error">{{ __('Xoá chiến dịch') }}</p>
            <p class="text-xs text-base-content/60">{{ __('Xoá vĩnh viễn chiến dịch :year và file logo đã tải lên.', ['year' => $campaign->year]) }}</p>
        </div>
        <form method="POST" action="{{ route('backend.provinces.campaign.destroy', ['province' => $province, 'campaign' => $campaign->id]) }}" @submit="confirmDelete($event)">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-error btn-outline btn-sm">{{ __('Xoá chiến dịch này') }}</button>
        </form>
    </div>
    @endif
</div>
@endsection

@push('scripts')
    @vite([
        'resources/js/modules/tom-select.js',
        'resources/js/modules/flatpickr.js',
        'resources/js/modules/filepond.js',
        'Modules/ProvinceShowcase/resources/assets/js/province-showcase.js',
    ], 'build/backend')
@endpush

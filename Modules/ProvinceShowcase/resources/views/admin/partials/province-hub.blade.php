@php
    $placeType = \Modules\ProvinceShowcase\Enums\ProvincePlaceType::tryFrom((string) $province->place_type);
    $hubSpotlight = $campaignList->firstWhere('is_spotlight', true);
    $publicUrl = $province->slug ? route('province.public.show', ['type' => $province->place_type, 'slug' => $province->slug]) : null;
    $profileChecks = \Modules\ProvinceShowcase\Support\ProvinceProfile::checks($province);
    $profileScore = \Modules\ProvinceShowcase\Support\ProvinceProfile::score($profileChecks);
    $tabs = [
        'info' => [__('Thông tin & truyền thông'), route('backend.provinces.edit', $province), null],
        'campaign' => [__('Chiến dịch & nhận diện'), route('backend.provinces.campaign.edit', $province), $campaignList->count()],
        'activities' => [__('Hoạt động hưởng ứng'), route('backend.provinces.activities.index', $province), \Modules\ProvinceShowcase\Models\CampaignActivity::query()->involving($province)->count()],
    ];
@endphp
<div class="card bg-base-100 shadow-sm border border-base-200 mb-5 overflow-hidden">
    <div class="flex flex-wrap items-center gap-4 p-4">
        <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-base-300 bg-base-200">
            @if($province->logo)
            <img src="{{ $province->logoUrl() }}" alt="{{ $province->name }}" width="56" height="56" class="h-full w-full object-contain p-1">
            @else
            <span class="text-xl font-bold text-base-content/40">{{ mb_strtoupper(mb_substr($province->short_name ?: $province->name, 0, 1)) }}</span>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-base-content">{{ $province->name }}</h1>
                @if($placeType)<span class="badge badge-sm {{ $placeType->badgeClass() }}">{{ $placeType->label() }}</span>@endif
                <span class="badge badge-sm {{ $province->is_active ? 'badge-success badge-soft' : 'badge-ghost' }}">{{ $province->is_active ? __('Hoạt động') : __('Ngừng') }}</span>
                @if($province->is_featured)<span class="badge badge-sm badge-warning badge-soft">★ {{ __('Nổi bật') }}</span>@endif
                @if($hubSpotlight)<span class="badge badge-sm badge-success">◉ {{ __('Tâm điểm đăng nhập') }}</span>@endif
            </div>
            <p class="mt-0.5 flex flex-wrap gap-x-3 text-sm text-base-content/50">
                <span>{{ __('Mã') }} <span class="font-mono">{{ $province->province_code }}</span></span>
                @if($province->region)<span>{{ $province->region->name }}</span>@endif
                @if($province->slug)<span class="font-mono">/{{ $province->place_type }}/{{ $province->slug }}</span>@endif
            </p>
        </div>
        <div class="flex items-center gap-4">
            <div class="hidden items-center gap-2 md:flex" title="{{ collect($profileChecks)->map(fn ($ok, $label) => ($ok ? '✓ ' : '✗ ').$label)->implode(' · ') }}">
                <div class="radial-progress text-primary text-[0.65rem] font-semibold" style="--value:{{ $profileScore }}; --size:2.5rem; --thickness:3px" role="progressbar" aria-valuenow="{{ $profileScore }}">{{ $profileScore }}%</div>
                <div class="text-xs leading-tight">
                    <p class="text-base-content/50">{{ __('Hồ sơ truyền thông') }}</p>
                    <p class="font-semibold">{{ collect($profileChecks)->filter()->count() }}/{{ count($profileChecks) }}</p>
                </div>
            </div>
            <div class="hidden items-center gap-2 md:flex">
                <div class="flex size-10 items-center justify-center rounded-full bg-base-200 text-sm font-bold">{{ $campaignList->count() }}</div>
                <div class="text-xs leading-tight">
                    <p class="text-base-content/50">{{ __('Chiến dịch') }}</p>
                    <p class="font-semibold">{{ $campaignList->first()?->year ? __('Mới nhất :year', ['year' => $campaignList->first()->year]) : __('Chưa có') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                @if($publicUrl)
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">{{ __('Trang công khai') }} ↗</a>
                @endif
                <a href="{{ route('backend.provinces.index') }}" class="btn btn-ghost btn-sm gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    {{ __('Danh sách') }}
                </a>
            </div>
        </div>
    </div>
    <nav class="flex gap-1 overflow-x-auto border-t border-base-200 px-3" role="tablist">
        @foreach($tabs as $key => [$label, $url, $count])
        <a href="{{ $url }}" role="tab" aria-selected="{{ $active === $key ? 'true' : 'false' }}"
           class="flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium transition {{ $active === $key ? 'border-primary text-primary' : 'border-transparent text-base-content/60 hover:text-base-content' }}">
            {{ $label }}
            @if($count !== null)<span class="badge badge-sm {{ $active === $key ? 'badge-primary' : 'badge-ghost' }}">{{ $count }}</span>@endif
        </a>
        @endforeach
    </nav>
</div>

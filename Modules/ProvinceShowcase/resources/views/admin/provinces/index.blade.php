@extends('layouts.backend')
@section('title', __('Tỉnh thành'))

@section('content')
<div x-data="provinceListPage({{ Js::from([
    'apiUrl' => route('backend.api.provinces.items'),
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
            <h1 class="text-2xl font-bold text-base-content">{{ __('Tỉnh thành') }}</h1>
            <p class="text-sm text-base-content/50 mt-0.5">{{ __('Danh sách tỉnh/thành phố') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($spotlight)
            <a href="{{ route('backend.provinces.campaign.edit', ['province' => $spotlight->province_id, 'campaign' => $spotlight->id]) }}"
               class="badge badge-success badge-outline gap-1 hover:badge-success">
                {{ __('◉ Tâm điểm đăng nhập: :name', ['name' => $spotlight->name_vi]) }}
            </a>
            @else
            <span class="badge badge-ghost gap-1">{{ __('Chưa chỉ định tâm điểm đăng nhập') }}</span>
            @endif
            <span class="badge badge-warning badge-outline gap-1">{{ __('★ Nổi bật: :featured_count/:featured_max', ['featured_count' => $featuredCount, 'featured_max' => $featuredMax]) }}</span>
        </div>
    </div>

    @include('provinceshowcase::admin.provinces.partials.activity-radar')

    <div class="section-page">
        <div class="card bg-base-100 mb-4">
            <div class="card-body filter-bar py-3 px-3">
                <div class="filter-grid">

                    <div class="form-control filter-grid-wide">
                        <label class="label py-0.5">
                            <span class="label-text text-xs font-medium">{{ __('Tìm kiếm') }}</span>
                            <span class="label-text-alt text-xs text-base-content/40">{{ __('Tên, mã, slug') }}</span>
                        </label>
                        <div class="input input-sm input-bordered flex items-center gap-2 bg-base-100">
                            <svg class="w-3.5 h-3.5 text-base-content/40 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="filters.search" @input.debounce.350ms="onFilterChange()"
                                   placeholder="{{ __('Nhập tên/mã tỉnh...') }}" class="grow bg-transparent outline-none text-sm">
                            <button x-show="filters.search" @click="clearSearch()"
                                    class="text-base-content/30 hover:text-base-content transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Vùng') }}</span></label>
                        <select id="ts-region" x-model="filters.region_id" @change="onFilterChange()"
                                data-ts-placeholder="{{ __('Tất cả vùng') }}"
                                class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            @foreach($regions as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Loại') }}</span></label>
                        <select id="ts-place_type" x-model="filters.place_type" @change="onFilterChange()"
                                data-ts-placeholder="{{ __('Tất cả loại') }}"
                                class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            @foreach($placeTypes as $t)
                            <option value="{{ $t['value'] }}">{{ $t['text'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Nổi bật') }}</span></label>
                        <select id="ts-is_featured" x-model="filters.is_featured" @change="onFilterChange()"
                                data-ts-placeholder="{{ __('Tất cả') }}"
                                class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            <option value="1">{{ __('Nổi bật') }}</option>
                            <option value="0">{{ __('Không nổi bật') }}</option>
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Trạng thái') }}</span></label>
                        <select id="ts-is_active" x-model="filters.is_active" @change="onFilterChange()"
                                data-ts-placeholder="{{ __('Tất cả trạng thái') }}"
                                class="select select-sm select-bordered w-full">
                            <option value="">{{ __('Tất cả') }}</option>
                            <option value="1">{{ __('Hoạt động') }}</option>
                            <option value="0">{{ __('Ngừng hoạt động') }}</option>
                        </select>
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
                <div id="province-table"></div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
    <x-tabulator-theme />
    @vite(['Modules/ProvinceShowcase/resources/assets/sass/province-showcase.scss'], 'build/backend')
@endpush

@push('scripts')
    @vite([
        'resources/js/modules/tabulator.js',
        'resources/js/modules/tom-select.js',
        'resources/js/modules/flatpickr.js',
        'Modules/ProvinceShowcase/resources/assets/js/province-showcase.js',
    ], 'build/backend')
@endpush

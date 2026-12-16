@extends('layouts.backend')
@section('title', __('Sửa tỉnh thành').' — '.$province->name)

@section('content')

@include('provinceshowcase::admin.partials.province-hub', ['active' => 'info'])

@if(session('success'))
<div class="alert alert-success alert-soft mb-4 text-sm"><span>{{ session('success') }}</span></div>
@endif

@if($errors->any())
<div class="alert alert-error py-3 px-4 mb-5 flex items-start gap-3 text-sm">
    <div>
        <p class="font-semibold">{{ __('Có :count lỗi cần kiểm tra:', ['count' => $errors->count()]) }}</p>
        <ul class="mt-1.5 list-disc list-inside space-y-0.5 text-xs opacity-90">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
</div>
@endif

<form method="POST" action="{{ route('backend.provinces.update', $province) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_300px] gap-6 items-start">

        @php
            $mediaFields = ['logo', 'slogan', 'description', 'cover_image', 'tvc_video_url', 'vr360_map_url', 'highlight_tags'];
            $errorKeys = collect($errors->keys())->map(fn ($k) => \Illuminate\Support\Str::before($k, '.'));
            $initialTab = $errorKeys->intersect($mediaFields)->isNotEmpty() ? 'media' : (request('tab') === 'campaigns' ? 'campaigns' : 'admin');
            $tags = old('highlight_tags', $province->highlight_tags ?? []);
        @endphp
        <div class="card min-w-0 bg-base-100 shadow-sm border border-base-200" x-data="{ tab: '{{ $initialTab }}' }" @province-tab.window="tab = $event.detail; $el.scrollIntoView({ behavior: 'smooth', block: 'start' })">

            <div class="border-b border-base-200 px-3">
                <nav class="flex -mb-px overflow-x-auto whitespace-nowrap" role="tablist">
                    @foreach(['admin' => __('Hành chính'), 'media' => __('Truyền thông & Media'), 'campaigns' => __('Chiến dịch')] as $key => $label)
                    <button type="button" role="tab" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'"
                            class="flex items-center gap-1.5 px-1 py-4 mr-6 text-sm font-medium border-b-2 transition-colors"
                            :class="tab === '{{ $key }}' ? 'border-primary text-primary' : 'border-transparent text-base-content/50 hover:text-base-content hover:border-base-content/20'">
                        {{ $label }}
                        @if($key === 'campaigns')<span class="badge badge-xs badge-ghost">{{ $campaignList->count() }}</span>@endif
                    </button>
                    @endforeach
                </nav>
            </div>

            <div class="card-body p-4 space-y-4" x-show="tab === 'admin'">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Tên tỉnh/thành phố') }}</span>
                        </label>
                        <input type="text" value="{{ $province->name }}" disabled
                               class="input input-bordered input-sm w-full">
                    </div>

                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Tên ngắn') }} <span class="text-error">*</span></span>
                        </label>
                        <input type="text" name="short_name" value="{{ old('short_name', $province->short_name) }}" maxlength="255"
                               class="input input-bordered input-sm w-full @error('short_name') input-error @enderror" autofocus>
                        @error('short_name')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Mã tỉnh') }}</span>
                        </label>
                        <input type="text" value="{{ $province->province_code }}" disabled
                               class="input input-bordered input-sm w-full font-mono">
                    </div>

                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">Slug</span>
                        </label>
                        <input type="text" value="{{ $province->slug }}" disabled
                               class="input input-bordered input-sm w-full font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Loại') }}</span>
                        </label>
                        <select disabled class="select select-bordered select-sm w-full">
                            @foreach($placeTypes as $t)
                            <option value="{{ $t['value'] }}" @selected($province->place_type === $t['value'])>{{ $t['text'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Vùng') }}</span>
                        </label>
                        <select disabled class="select select-bordered select-sm w-full">
                            @foreach($regions as $r)
                            <option value="{{ $r->id }}" @selected($province->region_id === $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

            </div>

            <div class="card-body p-4 space-y-5" x-show="tab === 'media'" x-cloak>

                <div class="form-control" x-data="{ preview: {{ Js::from($province->logoUrl()) }}, remove: {{ old('remove_logo') ? 'true' : 'false' }} }">
                    <label class="label py-0 pb-1.5">
                        <span class="label-text font-medium">Logo</span>
                        <span class="label-text-alt text-xs text-base-content/40">{{ __('PNG nền trong suốt, JPG hoặc WEBP — tối đa 2MB, nên là ảnh vuông') }}</span>
                    </label>
                    <div class="flex items-center gap-4">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-base-300 bg-base-200">
                            <template x-if="preview && !remove">
                                <img :src="preview" alt="Logo {{ $province->name }}" class="h-full w-full object-contain p-1">
                            </template>
                            <template x-if="!preview || remove">
                                <span class="text-2xl font-bold text-base-content/30">{{ mb_strtoupper(mb_substr($province->short_name ?: $province->name, 0, 1)) }}</span>
                            </template>
                        </div>
                        <div class="min-w-0 flex-1">
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp"
                                   @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false; }"
                                   class="file-input file-input-bordered file-input-sm w-full @error('logo') file-input-error @enderror">
                            @error('logo')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                            @if($province->logo)
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-error">
                                <input type="checkbox" name="remove_logo" value="1" x-model="remove" class="checkbox checkbox-xs checkbox-error">
                                {{ __('Xoá logo hiện tại') }}
                            </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="form-control">
                    <label class="label py-0 pb-1.5">
                        <span class="label-text font-medium">{{ __('Khẩu hiệu (slogan)') }}</span>
                        <span class="label-text-alt text-xs text-base-content/40">{{ __('Thay cho dòng mô tả ở hero trang địa phương') }}</span>
                    </label>
                    <input type="text" name="slogan" value="{{ old('slogan', $province->slogan) }}" maxlength="255"
                           placeholder="{{ __('VD: Huế - Xứ sở hạnh phúc') }}"
                           class="input input-bordered input-sm w-full @error('slogan') input-error @enderror">
                    @error('slogan')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </div>

                <div class="form-control">
                    <label class="label py-0 pb-1.5">
                        <span class="label-text font-medium">{{ __('Giới thiệu điểm đến') }}</span>
                    </label>
                    <textarea name="description" rows="5" maxlength="5000"
                              placeholder="{{ __('Đoạn giới thiệu tổng quan về tỉnh/thành...') }}"
                              class="textarea textarea-bordered textarea-sm w-full leading-relaxed @error('description') textarea-error @enderror">{{ old('description', $province->description) }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </div>

                <div class="form-control"
                     x-data="{ tags: {{ Js::from(array_values($tags)) }}, draft: '',
                               add() { const t = this.draft.trim().replace(/,$/, '').trim(); if (t && !this.tags.includes(t) && this.tags.length < 10) this.tags.push(t); this.draft = ''; } }">
                    <label class="label py-0 pb-1.5">
                        <span class="label-text font-medium">{{ __('Thẻ nổi bật') }}</span>
                        <span class="label-text-alt text-xs text-base-content/40" x-text="tags.length + (' ' + @js(__('/ 10 thẻ')))"></span>
                    </label>
                    <div class="flex min-h-9 flex-wrap items-center gap-1.5 rounded-lg border border-base-300 px-2 py-1.5 focus-within:border-primary @error('highlight_tags') border-error @enderror @error('highlight_tags.*') border-error @enderror">
                        <template x-for="(tag, i) in tags" :key="tag">
                            <span class="badge badge-primary badge-outline gap-1 py-2.5">
                                <span x-text="tag"></span>
                                <input type="hidden" name="highlight_tags[]" :value="tag">
                                <button type="button" class="opacity-60 hover:opacity-100" @click="tags.splice(i, 1)" :aria-label="(@js(__('Xoá thẻ')) + ' ') + tag">✕</button>
                            </span>
                        </template>
                        <input type="text" x-model="draft" maxlength="50"
                               @keydown.enter.prevent="add()" @keydown.comma.prevent="add()" @blur="add()"
                               @keydown.backspace="if (!draft) tags.pop()"
                               placeholder="{{ __('VD: Kinh đô Ẩm thực — Enter để thêm') }}"
                               class="min-w-40 flex-1 bg-transparent text-sm outline-none">
                    </div>
                    <p class="mt-1 text-xs text-base-content/40">{{ __('Danh xưng đặc trưng hiển thị ở hero, VD: Kinh đô Ẩm thực, Kinh đô Áo dài, Festival Huế.') }}</p>
                    @error('highlight_tags')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    @error('highlight_tags.*')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </div>

                <div class="form-control" x-data="{ preview: {{ Js::from($province->coverImageUrl()) }}, remove: {{ old('remove_cover_image') ? 'true' : 'false' }} }">
                    <label class="label py-0 pb-1.5">
                        <span class="label-text font-medium">{{ __('Ảnh cover / banner') }}</span>
                        <span class="label-text-alt text-xs text-base-content/40">{{ __('JPG, PNG, WEBP — tối đa 4MB, khuyến nghị 1920×600') }}</span>
                    </label>
                    <template x-if="preview && !remove">
                        <div class="relative mb-2 aspect-[16/5] overflow-hidden rounded-lg border border-base-300 bg-base-200">
                            <img :src="preview" alt="{{ __('Ảnh cover :name', ['name' => $province->name]) }}" class="h-full w-full object-cover">
                        </div>
                    </template>
                    <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"
                           @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false; }"
                           class="file-input file-input-bordered file-input-sm w-full @error('cover_image') file-input-error @enderror">
                    @error('cover_image')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    @if($province->cover_image)
                    <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-error">
                        <input type="checkbox" name="remove_cover_image" value="1" x-model="remove" class="checkbox checkbox-xs checkbox-error">
                        {{ __('Xoá ảnh cover hiện tại') }}
                    </label>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Video TVC quảng bá') }}</span>
                        </label>
                        <input type="url" name="tvc_video_url" value="{{ old('tvc_video_url', $province->tvc_video_url) }}" maxlength="500"
                               placeholder="https://www.youtube.com/watch?v=..."
                               class="input input-bordered input-sm w-full @error('tvc_video_url') input-error @enderror">
                        <p class="mt-1 text-xs text-base-content/40">Link YouTube/Vimeo.</p>
                        @error('tvc_video_url')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-control">
                        <label class="label py-0 pb-1.5">
                            <span class="label-text font-medium">{{ __('Bản đồ VR/AR 360') }}</span>
                        </label>
                        <input type="url" name="vr360_map_url" value="{{ old('vr360_map_url', $province->vr360_map_url) }}" maxlength="500"
                               placeholder="https://..."
                               class="input input-bordered input-sm w-full @error('vr360_map_url') input-error @enderror">
                        <p class="mt-1 text-xs text-base-content/40">{{ __('Link trải nghiệm thực tế ảo của điểm đến.') }}</p>
                        @error('vr360_map_url')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </div>
                </div>

            </div>

            <div class="card-body p-4 space-y-3" x-show="tab === 'campaigns'" x-cloak>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-semibold">{{ __('Chiến dịch của :name', ['name' => $province->short_name ?: $province->name]) }}</h2>
                        <p class="text-xs text-base-content/50">{{ __('Mỗi năm một chiến dịch. Chiến dịch được chỉ định tâm điểm sẽ hiển thị ở trang đăng nhập.') }}</p>
                    </div>
                    <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'new' => 1]) }}" class="btn btn-primary btn-sm">+ {{ __('Chiến dịch mới') }}</a>
                </div>
                @if($campaignList->isEmpty())
                <div class="rounded-lg border-2 border-dashed border-base-300 py-10 text-center text-sm text-base-content/50">
                    {{ __('Chưa có chiến dịch nào.') }}
                    <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'new' => 1]) }}" class="link link-primary">{{ __('Tạo chiến dịch đầu tiên') }}</a>
                </div>
                @else
                <div class="overflow-x-auto rounded-lg border border-base-200">
                    <table class="table table-sm">
                        <thead>
                            <tr class="bg-base-200/50">
                                <th class="w-16">{{ __('Năm') }}</th>
                                <th>{{ __('Chiến dịch') }}</th>
                                <th>{{ __('Thời gian') }}</th>
                                <th class="text-center">{{ __('Mốc') }}</th>
                                <th>{{ __('Trạng thái') }}</th>
                                <th class="w-20"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($campaignList as $c)
                            <tr class="hover">
                                <td class="font-bold tabular-nums">{{ $c->year }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded border border-base-200" style="background: {{ $c->surface }}">
                                            @if($c->logo_url)
                                            <img src="{{ $c->logo_url }}" alt="" width="32" height="32" class="h-full w-full object-contain">
                                            @else
                                            <span class="size-3 rounded-full" style="background: {{ $c->primary }}"></span>
                                            @endif
                                        </span>
                                        <div class="min-w-0 max-w-64">
                                            <p class="truncate font-medium" title="{{ $c->name }}">{{ $c->name }}</p>
                                            @if($c->theme)<p class="truncate text-xs text-base-content/50" title="{{ $c->theme }}">{{ $c->theme }}</p>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs tabular-nums">{{ $c->period ?? '—' }}</td>
                                <td class="whitespace-nowrap text-center text-xs tabular-nums">
                                    <span class="font-semibold">{{ $c->milestones_total }}</span>
                                    @if($c->milestones_upcoming)<span class="block text-[0.65rem] text-base-content/40">{{ __(':count sắp tới', ['count' => $c->milestones_upcoming]) }}</span>@endif
                                </td>
                                <td>
                                    <div class="flex flex-col items-start gap-1 whitespace-nowrap">
                                        @if($c->is_spotlight)<span class="badge badge-success badge-sm">{{ __('Tâm điểm') }}</span>@endif
                                        @if($c->is_running)<span class="badge badge-info badge-soft badge-sm">{{ __('Đang diễn ra') }}</span>@endif
                                        @if(! $c->logo_url)<span class="badge badge-warning badge-soft badge-sm">{{ __('Thiếu logo') }}</span>@endif
                                    </div>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $c->id]) }}" class="btn btn-ghost btn-xs whitespace-nowrap">{{ __('Mở') }} →</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

        </div>

        <div class="xl:sticky xl:top-4 space-y-4">
            @php
                $hubLatest = $campaignList->firstWhere('is_spotlight', true) ?? $campaignList->first();
                $profileChecks = \Modules\ProvinceShowcase\Support\ProvinceProfile::checks($province);
            @endphp
            <div class="card bg-base-100 shadow-sm border border-base-200">
                <div class="card-body p-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-base-content/40 uppercase tracking-wide">{{ __('Chiến dịch & tâm điểm') }}</p>
                        <a href="{{ route('backend.provinces.campaign.edit', $province) }}" class="link link-primary link-hover text-xs">{{ __('Quản lý') }} →</a>
                    </div>
                    @if($hubLatest)
                    <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $hubLatest->id]) }}"
                       class="block rounded-lg border border-base-200 p-3 transition hover:border-primary/40" style="background: {{ $hubLatest->surface }}">
                        <div class="flex items-center gap-2">
                            @if($hubLatest->logo_url)
                            <img src="{{ $hubLatest->logo_url }}" alt="" width="40" height="40" class="size-10 object-contain">
                            @endif
                            <div class="min-w-0">
                                <p class="text-xs font-bold tabular-nums" style="color: {{ $hubLatest->primary }}">{{ $hubLatest->year }}</p>
                                <p class="line-clamp-2 text-sm font-semibold leading-snug" style="color: {{ $hubLatest->primary }}">{{ $hubLatest->name }}</p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @if($hubLatest->is_spotlight)<span class="badge badge-success badge-xs">{{ __('Tâm điểm đăng nhập') }}</span>@endif
                            <span class="badge badge-ghost badge-xs">{{ __(':count mốc', ['count' => $hubLatest->milestones_total]) }}</span>
                            @if($hubLatest->period)<span class="badge badge-ghost badge-xs">{{ $hubLatest->period }}</span>@endif
                        </div>
                    </a>
                    @else
                    <a href="{{ route('backend.provinces.campaign.edit', ['province' => $province, 'new' => 1]) }}" class="btn btn-outline btn-sm w-full">+ {{ __('Tạo chiến dịch') }}</a>
                    @endif
                    @if($spotlight && (int) $spotlight->province_id !== (int) $province->id)
                    <p class="text-xs text-base-content/50">{{ __('Tâm điểm đăng nhập hiện thuộc tỉnh khác: :name.', ['name' => $spotlight->name_vi]) }}</p>
                    @elseif(! $spotlight)
                    <p class="text-xs text-base-content/50">{{ __('Chưa có tỉnh/thành nào làm tâm điểm đăng nhập.') }}</p>
                    @endif
                </div>
            </div>

            <div class="card min-w-0 bg-base-100 shadow-sm border border-base-200">
                <div class="card-body gap-2 p-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-base-content/40 uppercase tracking-wide">{{ __('Hoạt động hưởng ứng') }}</p>
                        <a href="{{ route('backend.provinces.activities.index', $province) }}" class="link link-hover text-xs text-primary">{{ __('Quản lý') }} →</a>
                    </div>
                    @forelse($activityCampaigns as $ac)
                    <a href="{{ route('backend.provinces.activities.index', ['province' => $province, 'campaign' => $ac->id]) }}" class="flex items-center gap-2 rounded-lg border border-base-200 px-2.5 py-2 hover:bg-base-200/50">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium" title="{{ $ac->name }}">{{ $ac->name }}</span>
                            <span class="block text-xs text-base-content/50">{{ $ac->is_host ? __('Chủ trì') : __(':host chủ trì', ['host' => $ac->host_name]) }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block text-sm font-bold tabular-nums">{{ $ac->is_host ? $ac->total : $ac->mine }}</span>
                            <span class="block text-[0.65rem] text-base-content/50">{{ $ac->is_host ? __('tổng') : __('của tỉnh') }}</span>
                        </span>
                    </a>
                    @empty
                    <p class="text-xs text-base-content/50">{{ __('Chưa tham gia chiến dịch nào.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card bg-base-100 shadow-sm border border-base-200">
                <div class="card-body p-3">
                    <div class="mb-2 flex items-center justify-between">
                        <p class="text-xs font-semibold text-base-content/40 uppercase tracking-wide">{{ __('Hồ sơ truyền thông') }}</p>
                        <span class="text-xs font-semibold tabular-nums">{{ count(array_filter($profileChecks)) }}/{{ count($profileChecks) }}</span>
                    </div>
                    <progress class="progress progress-primary mb-2 w-full" value="{{ \Modules\ProvinceShowcase\Support\ProvinceProfile::score($profileChecks) }}" max="100"></progress>
                    <ul class="grid grid-cols-2 gap-x-2 gap-y-1">
                        @foreach($profileChecks as $label => $ok)
                        <li class="flex items-center gap-1.5 text-xs {{ $ok ? '' : 'text-base-content/50' }}">
                            <span class="flex size-3.5 items-center justify-center rounded-full text-[0.55rem] {{ $ok ? 'bg-success text-success-content' : 'border border-base-300' }}">{{ $ok ? '✓' : '' }}</span>
                            {{ $label }}
                        </li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn btn-ghost btn-xs mt-2 w-full" @click="$dispatch('province-tab', 'media')">{{ __('Bổ sung ở tab Truyền thông') }}</button>
                </div>
            </div>
            <div class="card bg-base-100 shadow-sm border border-base-200">
                <div class="card-body p-3">

                    <p class="text-xs font-semibold text-base-content/40 uppercase tracking-wide mb-3">{{ __('Hiển thị') }}</p>

                    <label class="flex items-start gap-2.5 cursor-pointer select-none group mb-1">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1"
                               class="checkbox checkbox-sm checkbox-warning mt-0.5 shrink-0" @checked(old('is_featured', $province->is_featured))>
                        <span class="text-sm font-medium group-hover:text-primary transition-colors">{{ __('Hiển thị nổi bật') }}</span>
                    </label>
                    <p class="text-xs text-base-content/50 mb-1 pl-7">{{ __('Đang chọn :featured_count/:featured_max tỉnh/thành', ['featured_count' => $featuredCount, 'featured_max' => $featuredMax]) }}</p>
                    @error('is_featured')<p class="text-xs text-error mb-1 pl-7">{{ $message }}</p>@enderror
                    <div class="mb-4"></div>


                    <label class="flex items-start gap-2.5 cursor-pointer select-none group mb-4">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               class="checkbox checkbox-sm checkbox-primary mt-0.5 shrink-0" @checked(old('is_active', $province->is_active))>
                        <span class="text-sm font-medium group-hover:text-primary transition-colors">{{ __('Hoạt động') }}</span>
                    </label>

                    <div class="form-control mb-3">
                        <label class="label py-0 pb-1">
                            <span class="label-text text-xs font-medium">{{ __('Thứ tự hiển thị') }}</span>
                            <span class="label-text-alt text-xs text-base-content/40">{{ __('Thứ tự tab') }}</span>
                        </label>
                        <input type="number" name="order_column" min="0" value="{{ old('order_column', $province->order_column) }}"
                               class="input input-bordered input-sm w-full @error('order_column') input-error @enderror">
                        @error('order_column')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('backend.provinces.index') }}" class="btn btn-ghost btn-sm flex-1">{{ __('Hủy') }}</a>
                        <button type="submit" class="btn btn-primary btn-sm flex-1 gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            {{ __('Lưu thay đổi') }}
                        </button>
                    </div>

                    <p class="text-center text-xs text-base-content/30 mt-2.5">
                        <span class="text-error">*</span> {{ __('là trường bắt buộc') }}
                    </p>

                </div>
            </div>
        </div>

    </div>
</form>

@endsection

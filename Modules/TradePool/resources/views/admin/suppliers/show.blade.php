@extends('layouts.backend')
@section('title', $profile->ocopSubject->name.' — Trade-Pool')

@section('content')
@php($subject = $profile->ocopSubject)
<div class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold text-base-content truncate">{{ $subject->name }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-1.5">
            <span class="badge badge-sm badge-soft {{ $profile->eligibility->badgeClass() }}">{{ $profile->eligibility->label() }}</span>
            @if($subject->ocop_star)<span class="badge badge-sm badge-soft badge-warning">OCOP {{ str_repeat('★', (int) $subject->ocop_star) }}</span>@endif
            @if($subject->province_name)<span class="badge badge-sm badge-ghost">{{ $subject->province_name }}</span>@endif
            @if($profile->foodSafetyExpiresSoon())<span class="badge badge-sm badge-soft badge-error">{{ __('ATTP sắp/đã hết hạn') }}</span>@endif
        </div>
    </div>
</div>

@include('tradepool::admin.partials.flash')

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    <div class="space-y-6 min-w-0">

        <div class="card bg-base-100 border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Sản phẩm & dư địa') }}</h2>
                <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200" x-data="tradePoolLocalTable({{ Js::from([
                    'columns' => 'supplierProducts',
                    'data' => $productRows,
                    'hide' => auth()->user()->can('trade-pool.view-prices') ? [] : ['min_price'],
                    'emptyText' => __('Chủ thể chưa có sản phẩm OCOP nào.'),
                ]) }})"><div x-ref="table"></div></div>
            </div>
        </div>

        <form method="POST" action="{{ route('backend.trade-pool.suppliers.update', $profile) }}" class="card bg-base-100 border border-base-200">
            @csrf
            @method('PUT')
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Hồ sơ B2B') }}</h2>
                <p class="text-xs text-base-content/50 -mt-1">{{ __('Thông tin liên hệ chỉ admin thấy — không hiển thị cho bên mua.') }}</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-2">
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Người liên hệ') }} <span class="text-error">*</span></span>
                        <input type="text" name="contact_name" value="{{ old('contact_name', $profile->contact_name) }}" class="input input-sm input-bordered" required>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Số điện thoại') }} <span class="text-error">*</span></span>
                        <input type="text" name="contact_phone" value="{{ old('contact_phone', $profile->contact_phone) }}" class="input input-sm input-bordered" required>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Email nhận link cập nhật') }}</span>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $profile->contact_email) }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Số giấy chứng nhận ATTP') }}</span>
                        <input type="text" name="food_safety_cert_no" value="{{ old('food_safety_cert_no', $profile->food_safety_cert_no) }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Hạn giấy chứng nhận ATTP') }}</span>
                        <input type="text" name="food_safety_cert_expiry" value="{{ old('food_safety_cert_expiry', $profile->food_safety_cert_expiry?->toDateString()) }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Chu kỳ nhắc cập nhật (ngày)') }}</span>
                        <input type="number" min="7" max="180" name="reminder_cycle_days" value="{{ old('reminder_cycle_days', $profile->reminder_cycle_days) }}" class="input input-sm input-bordered" required>
                    </label>
                    <label class="flex items-center gap-2 md:col-span-3 cursor-pointer">
                        <input type="checkbox" name="can_issue_einvoice" value="1" class="checkbox checkbox-sm" @checked(old('can_issue_einvoice', $profile->can_issue_einvoice))>
                        <span class="text-sm">{{ __('Cơ sở xuất được hoá đơn điện tử') }}</span>
                    </label>
                    <label class="form-control md:col-span-3">
                        <span class="label-text text-sm font-medium mb-1">{{ __('Ghi chú nội bộ') }}</span>
                        <textarea name="notes" rows="3" class="textarea textarea-bordered textarea-sm">{{ old('notes', $profile->notes) }}</textarea>
                    </label>
                </div>
                <div class="card-actions justify-end mt-2">
                    <button class="btn btn-primary btn-sm">{{ __('Lưu hồ sơ') }}</button>
                </div>
            </div>
        </form>

        <div class="card bg-base-100 border border-base-200" x-data="{ open: {{ $errors->hasAny(['kind', 'level', 'decision_no', 'decision_date', 'issuer', 'recognition_year', 'certificates', 'certificates.*']) ? 'true' : 'false' }} }">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <h2 class="card-title text-base">{{ __('Công nhận CNNT tiêu biểu & khác') }}</h2>
                    <button type="button" class="btn btn-outline btn-xs" @click="open = !open">{{ __('+ Thêm công nhận') }}</button>
                </div>

                <form method="POST" action="{{ route('backend.trade-pool.recognitions.store', $profile) }}" enctype="multipart/form-data"
                      x-show="open" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-3 border border-base-200 rounded-lg p-4 mt-2">
                    @csrf
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Loại công nhận') }}</span>
                        <select data-ts name="kind" class="select select-sm select-bordered">
                            @foreach($recognitionKinds as $k)<option value="{{ $k->value }}" @selected(old('kind') === $k->value)>{{ $k->label() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Cấp công nhận') }}</span>
                        <select data-ts name="level" class="select select-sm select-bordered">
                            @foreach($recognitionLevels as $l)<option value="{{ $l->value }}" @selected(old('level', 'province') === $l->value)>{{ $l->label() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Áp dụng cho sản phẩm') }}</span>
                        <select data-ts name="ocop_product_id" class="select select-sm select-bordered">
                            <option value="">{{ __('— Toàn cơ sở —') }}</option>
                            @foreach($products as $row)<option value="{{ $row->product->id }}" @selected((int) old('ocop_product_id') === $row->product->id)>{{ $row->product->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Số quyết định') }} <span class="text-error">*</span></span>
                        <input type="text" name="decision_no" value="{{ old('decision_no') }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Ngày quyết định') }} <span class="text-error">*</span></span>
                        <input type="text" name="decision_date" value="{{ old('decision_date') }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Năm bình chọn') }} <span class="text-error">*</span></span>
                        <input type="number" name="recognition_year" value="{{ old('recognition_year', now()->year) }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control md:col-span-2">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Cơ quan ban hành') }} <span class="text-error">*</span></span>
                        <input type="text" name="issuer" value="{{ old('issuer') }}" placeholder="{{ __('VD: UBND tỉnh …, Sở Công Thương …') }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Hiệu lực đến') }}</span>
                        <input type="text" name="valid_until" value="{{ old('valid_until') }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
                    </label>
                    <label class="form-control md:col-span-2">
                        <span class="label-text text-xs font-medium mb-1">{{ __('File quyết định / giấy chứng nhận') }} <span class="text-error">*</span></span>
                        <input type="file" name="certificates[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" class="file-input file-input-bordered file-input-sm w-full">
                        <span class="text-xs text-base-content/50 mt-1">{{ __('PDF/ảnh, tối đa 20MB/tệp. Chỉ admin xem được.') }}</span>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Ghi chú') }}</span>
                        <input type="text" name="note" value="{{ old('note') }}" class="input input-sm input-bordered">
                    </label>
                    <div class="md:col-span-3 flex justify-end">
                        <button class="btn btn-primary btn-sm">{{ __('Lưu công nhận') }}</button>
                    </div>
                </form>

                <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200 mt-2" x-data="tradePoolLocalTable({{ Js::from([
                    'columns' => 'recognitions',
                    'data' => $recognitionRows,
                    'emptyText' => __('Chưa có công nhận nào.'),
                ]) }})"><div x-ref="table"></div></div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Tiêu chí vào Pool') }}</h2>
                <ul class="space-y-2 mt-1">
                    @foreach($checks as $check)
                    <li class="flex gap-2 text-sm">
                        <span class="{{ $check['passed'] ? 'text-success' : 'text-error' }} font-bold">{{ $check['passed'] ? '✓' : '✗' }}</span>
                        <span>
                            {{ $check['label'] }}
                            <span class="block text-xs text-base-content/50">{{ $check['detail'] }}</span>
                        </span>
                    </li>
                    @endforeach
                </ul>
                @if($profile->approved_at)
                <p class="text-xs text-base-content/50 mt-2">{{ __('Duyệt bởi :name lúc :time', ['name' => $profile->approvedBy?->name ?? '—', 'time' => format_datetime($profile->approved_at)]) }}</p>
                @endif
                @if($profile->eligibility_override_reason)
                <p class="text-xs mt-1"><span class="font-medium">{{ __('Lý do:') }}</span> {{ $profile->eligibility_override_reason }}</p>
                @endif

                <form method="POST" action="{{ route('backend.trade-pool.suppliers.eligibility', $profile) }}" class="space-y-2 mt-3 border-t border-base-200 pt-3">
                    @csrf
                    <select data-ts name="eligibility" class="select select-sm select-bordered w-full">
                        @foreach($eligibilities as $e)
                        <option value="{{ $e->value }}" @selected($profile->eligibility === $e)>{{ $e->label() }}</option>
                        @endforeach
                    </select>
                    <textarea name="reason" rows="2" class="textarea textarea-bordered textarea-sm w-full" placeholder="{{ __('Lý do (bắt buộc khi duyệt vượt tiêu chí, tạm ngưng hoặc không đạt)') }}">{{ old('reason') }}</textarea>
                    <button class="btn btn-sm btn-outline w-full">{{ __('Cập nhật trạng thái') }}</button>
                </form>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200" x-data="{ copied: false }">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Link cập nhật dư địa') }}</h2>
                <p class="text-xs text-base-content/60">{{ __('Cơ sở mở link trên điện thoại, không cần đăng nhập, chỉ sửa trạng thái và số lượng — không thấy giá. Link hết hạn sau :days ngày; tạo link mới sẽ thu hồi link cũ.', ['days' => config('tradepool.link_ttl_days', 7)]) }}</p>

                @if(session('issued_link_url'))
                <div class="bg-base-200 rounded-lg p-2 mt-2">
                    <input type="text" readonly value="{{ session('issued_link_url') }}" class="input input-xs input-bordered w-full font-mono" x-ref="url" @focus="$event.target.select()">
                    <button type="button" class="btn btn-xs btn-primary w-full mt-2"
                            @click="navigator.clipboard.writeText($refs.url.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-show="!copied">{{ __('Sao chép link để gửi qua Zalo') }}</span>
                        <span x-show="copied" x-cloak>{{ __('Đã sao chép') }}</span>
                    </button>
                </div>
                @endif

                <div class="grid grid-cols-2 gap-2 mt-2">
                    <form method="POST" action="{{ route('backend.trade-pool.links.store', $profile) }}">
                        @csrf
                        <input type="hidden" name="channel" value="manual_copy">
                        <button class="btn btn-sm btn-outline w-full">{{ __('Tạo link') }}</button>
                    </form>
                    <form method="POST" action="{{ route('backend.trade-pool.links.store', $profile) }}">
                        @csrf
                        <input type="hidden" name="channel" value="email">
                        <button class="btn btn-sm btn-outline w-full" @disabled(blank($profile->contact_email))>{{ __('Gửi email') }}</button>
                    </form>
                </div>

                @if($links->isNotEmpty())
                <ul class="divide-y divide-base-200 mt-3 text-xs">
                    @foreach($links as $link)
                    <li class="py-2 flex items-start gap-2">
                        <div class="flex-1 min-w-0">
                            <span class="badge badge-xs {{ $link->isActive() ? 'badge-success' : 'badge-ghost' }}">{{ $link->isActive() ? __('Hiệu lực') : ($link->revoked_at ? __('Đã thu hồi') : __('Hết hạn')) }}</span>
                            <span class="text-base-content/60">{{ $link->sent_via->label() }} · {{ format_datetime($link->created_at) }}</span>
                            <span class="block text-base-content/50">
                                {{ __('Mở: :opened · Lưu: :count lần', ['opened' => $link->first_opened_at ? format_datetime($link->first_opened_at) : __('chưa'), 'count' => $link->use_count]) }}
                            </span>
                        </div>
                        @if($link->isActive())
                        <form method="POST" action="{{ route('backend.trade-pool.links.destroy', [$profile, $link]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-ghost btn-xs text-error">{{ __('Thu hồi') }}</button>
                        </form>
                        @endif
                    </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@include('tradepool::admin.partials.assets')

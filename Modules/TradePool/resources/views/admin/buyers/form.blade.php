@extends('layouts.backend')
@section('title', $buyer ? $buyer->organization_name : __('Thêm bên mua'))

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-base-content">{{ $buyer?->organization_name ?? __('Thêm bên mua') }}</h1>
    @if($buyer)
    <div class="mt-2 flex flex-wrap gap-1.5">
        <span class="badge badge-sm badge-soft {{ $buyer->status->badgeClass() }}">{{ $buyer->status->label() }}</span>
        @if($buyer->user)<span class="badge badge-sm badge-ghost">{{ __('Tài khoản: :email', ['email' => $buyer->user->email]) }}</span>@else<span class="badge badge-sm badge-ghost">{{ __('Admin tạo hộ') }}</span>@endif
    </div>
    @endif
</div>

@include('tradepool::admin.partials.flash')

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    <form method="POST" action="{{ $buyer ? route('backend.trade-pool.buyers.update', $buyer) : route('backend.trade-pool.buyers.store') }}" class="card bg-base-100 border border-base-200">
        @csrf
        @if($buyer) @method('PUT') @endif
        <div class="card-body">
            <h2 class="card-title text-base">{{ __('Thông tin bên mua') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                <label class="form-control md:col-span-2">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Tên đơn vị') }} <span class="text-error">*</span></span>
                    <input type="text" name="organization_name" value="{{ old('organization_name', $buyer?->organization_name) }}" class="input input-sm input-bordered" required>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Loại bên mua') }} <span class="text-error">*</span></span>
                    <select data-ts name="buyer_type" class="select select-sm select-bordered">
                        @foreach($types as $t)<option value="{{ $t->value }}" @selected(old('buyer_type', $buyer?->buyer_type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach
                    </select>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Số điểm bán') }}</span>
                    <input type="number" min="1" name="outlet_count" value="{{ old('outlet_count', $buyer?->outlet_count) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Người liên hệ') }} <span class="text-error">*</span></span>
                    <input type="text" name="contact_name" value="{{ old('contact_name', $buyer?->contact_name) }}" class="input input-sm input-bordered" required>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Số điện thoại') }} <span class="text-error">*</span></span>
                    <input type="text" name="phone" value="{{ old('phone', $buyer?->phone) }}" class="input input-sm input-bordered" required>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">Email</span>
                    <input type="email" name="email" value="{{ old('email', $buyer?->email) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Tỉnh/thành') }} <span class="text-error">*</span></span>
                    <select data-ts name="province_code" class="select select-sm select-bordered">
                        @foreach($provinces as $p)<option value="{{ $p->province_code }}" @selected(old('province_code', $buyer?->province_code ?? '01') === $p->province_code)>{{ $p->name }}</option>@endforeach
                    </select>
                </label>
                <label class="form-control md:col-span-2">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Địa chỉ') }}</span>
                    <input type="text" name="address" value="{{ old('address', $buyer?->address) }}" class="input input-sm input-bordered">
                </label>
            </div>
            <div class="card-actions justify-end mt-3"><button class="btn btn-primary btn-sm">{{ __('Lưu') }}</button></div>
        </div>
    </form>

    @if($buyer)
    <div class="space-y-6">
        @can('trade-pool.verify-buyers')
        <form method="POST" action="{{ route('backend.trade-pool.buyers.status', $buyer) }}" class="card bg-base-100 border border-base-200">
            @csrf
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Xác minh') }}</h2>
                @if($buyer->verified_at)
                <p class="text-xs text-base-content/60">{{ __('Xác minh bởi :name lúc :time', ['name' => $buyer->verifiedBy?->name ?? '—', 'time' => format_datetime($buyer->verified_at)]) }}</p>
                @endif
                @if($buyer->rejection_reason)<p class="text-xs"><span class="font-medium">{{ __('Lý do:') }}</span> {{ $buyer->rejection_reason }}</p>@endif
                <select data-ts name="status" class="select select-sm select-bordered w-full mt-1">
                    @foreach($statuses as $s)<option value="{{ $s->value }}" @selected($buyer->status === $s)>{{ $s->label() }}</option>@endforeach
                </select>
                <input type="text" name="reason" class="input input-sm input-bordered w-full" placeholder="{{ __('Lý do (bắt buộc khi từ chối/tạm khoá)') }}">
                <button class="btn btn-sm btn-outline w-full mt-1">{{ __('Cập nhật trạng thái') }}</button>
            </div>
        </form>
        @endcan

        <form method="POST" action="{{ route('backend.trade-pool.buyers.consent', $buyer) }}" class="card bg-base-100 border border-base-200"
              x-data="{ allow: {{ old('allow_public_reference', $buyer->allow_public_reference) ? 'true' : 'false' }} }">
            @csrf
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Nêu tên trong báo cáo B2G') }}</h2>
                <p class="text-xs text-base-content/60">{{ __('Mặc định báo cáo gửi cơ quan/hiệp hội chỉ ghi nhóm kênh (VD: "Chuỗi cửa hàng thực phẩm sạch quy mô 5 điểm bán tại Hà Nội"). Chỉ bật khi bên mua đồng ý và có căn cứ.') }}</p>
                <input type="hidden" name="allow_public_reference" :value="allow ? 1 : 0">
                <label class="flex items-center gap-2 cursor-pointer mt-1">
                    <input type="checkbox" class="toggle toggle-sm toggle-success" x-model="allow">
                    <span class="text-sm">{{ __('Bên mua đồng ý nêu tên thật') }}</span>
                </label>
                <input type="text" name="public_reference_note" x-show="allow" x-cloak value="{{ old('public_reference_note', $buyer->public_reference_note) }}" class="input input-sm input-bordered w-full" placeholder="{{ __('Căn cứ: email ngày…, biên bản…') }}">
                @if($buyer->public_reference_consented_at)
                <p class="text-xs text-base-content/50">{{ __('Ghi nhận lúc :time', ['time' => format_datetime($buyer->public_reference_consented_at)]) }}</p>
                @endif
                <button class="btn btn-sm btn-outline w-full mt-1">{{ __('Lưu') }}</button>
            </div>
        </form>

        @can('trade-pool.view-prices')
        @if($buyer->isVerified())
        <a href="{{ route('backend.trade-pool.quotes.create', ['buyer_profile_id' => $buyer->id]) }}" class="btn btn-primary btn-sm w-full">{{ __('Tạo báo giá cho bên mua này') }}</a>
        @endif
        @endcan
    </div>
    @endif
</div>
@endsection

@include('tradepool::admin.partials.assets')

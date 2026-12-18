@extends('layouts.backend')
@section('title', __('Tạo báo giá'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Tạo báo giá'), 'subtitle' => __('Nhập số lượng vào cột "Số lượng" của SKU cần báo — hệ thống tự áp bậc giá hiện hành')])
@endcomponent

@include('tradepool::admin.partials.flash')

<form method="POST" action="{{ route('backend.trade-pool.quotes.store') }}"
      x-data="tradePoolQuoteCreate({{ Js::from([
          'apiUrl' => route('backend.api.trade-pool.quotable-products'),
          'oldQuantities' => (object) array_filter((array) old('quantities', []), 'filled'),
      ]) }})" @submit="beforeSubmit($event)">
    @csrf
    <div x-ref="quantities"></div>

    <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_320px] gap-6 items-start">
        <div class="min-w-0">
            <div class="card bg-base-100 mb-4">
                <div class="card-body filter-bar py-3 px-3">
                    <div class="filter-grid">
                        <div class="form-control filter-grid-wide">
                            <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Lọc sản phẩm') }}</span></label>
                            <input type="text" x-model="filters.search" @input.debounce.350ms="onFilterChange()" @keydown.enter.prevent class="input input-sm input-bordered w-full">
                        </div>
                        <div class="form-control">
                            <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Ngành hàng') }}</span></label>
                            <select data-ts data-ts-tree x-model="filters.category_id" @change="onFilterChange()" data-ts-placeholder="{{ __('Tất cả') }}" class="select select-sm select-bordered w-full">
                                <option value="">{{ __('Tất cả') }}</option>
                                @foreach($categoryTree as ['category' => $c, 'depth' => $depth])
                                <option value="{{ $c->id }}" data-depth="{{ $depth }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-0 overflow-hidden tabulator-daisy"><div x-ref="table"></div></div>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 xl:sticky xl:top-4">
            <div class="card-body space-y-3">
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Bên mua (đã xác minh)') }} <span class="text-error">*</span></span>
                    <select name="buyer_profile_id" data-ts required class="select select-sm select-bordered" data-ts-placeholder="{{ __('— Chọn bên mua —') }}">
                        <option value="">{{ __('— Chọn bên mua —') }}</option>
                        @foreach($buyers as $b)
                        <option value="{{ $b->id }}" @selected((int) old('buyer_profile_id', $selectedBuyerId) === $b->id)>{{ $b->organization_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Hiệu lực (ngày)') }}</span>
                    <input type="number" min="1" max="90" name="valid_days" value="{{ old('valid_days', $defaultValidDays) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Điều khoản giao nhận chung') }}</span>
                    <textarea name="terms" rows="5" class="textarea textarea-bordered textarea-sm">{{ old('terms', __('Giá chưa gồm VAT. Thanh toán theo thoả thuận. Giao hàng gom chuyến về Hà Nội; thời gian chuẩn bị theo từng sản phẩm.')) }}</textarea>
                </label>
                <div class="rounded-lg bg-base-200 p-3 text-sm">
                    <div class="flex justify-between"><span>{{ __('Số SKU đã chọn') }}</span><strong x-text="selectedCount"></strong></div>
                    <div class="flex justify-between mt-1"><span>{{ __('Tạm tính') }}</span><strong x-text="formatTotal()"></strong></div>
                </div>
                <button class="btn btn-primary btn-sm w-full">{{ __('Tạo báo giá') }}</button>
            </div>
        </div>
    </div>
</form>
@endsection

@include('tradepool::admin.partials.assets')

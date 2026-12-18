@extends('layouts.backend')
@section('title', __('Trade-Pool: Bản đồ dư địa'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Bản đồ dư địa'), 'subtitle' => __('Năng lực cung còn trống của SKU niêm yết. Dữ liệu cũ hơn :days ngày hiển thị "Chưa cập nhật".', ['days' => $staleDays])])
@endcomponent

@include('tradepool::admin.partials.flash')

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.headroom'),
    'columns' => 'headroom',
    'filters' => ['search' => '', 'state' => '', 'category_id' => '', 'province_code' => '', 'include_unlisted' => false],
    'labels' => ['include_unlisted' => __('Gồm cả SKU chưa niêm yết')],
    'emptyText' => __('Không có SKU phù hợp.'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Sản phẩm hoặc cơ sở...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'state', 'label' => __('Tình trạng'), 'options' => $states])
                @include('tradepool::admin.partials.filter-select', ['key' => 'category_id', 'label' => __('Ngành hàng'), 'options' => $categoryTree, 'tree' => true])
                @include('tradepool::admin.partials.filter-select', ['key' => 'province_code', 'label' => __('Tỉnh/thành'), 'options' => $provinces])
            </div>
            <label class="flex items-center gap-2 cursor-pointer mt-2">
                <input type="checkbox" class="checkbox checkbox-xs" x-model="filters.include_unlisted" @change="onFilterChange()">
                <span class="text-xs">{{ __('Gồm cả SKU chưa niêm yết') }}</span>
            </label>
            @include('tradepool::admin.partials.filter-footer')
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0 overflow-hidden tabulator-daisy"><div x-ref="table"></div></div>
    </div>
</div>
@endsection

@include('tradepool::admin.partials.assets')

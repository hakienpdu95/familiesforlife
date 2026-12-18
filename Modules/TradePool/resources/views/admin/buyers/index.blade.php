@extends('layouts.backend')
@section('title', __('Trade-Pool: Bên mua'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Bên mua'), 'subtitle' => __('Chỉ bên mua đã xác minh mới xem được giá sỉ và nhận báo giá')])
    @slot('actions')
    <a href="{{ route('backend.trade-pool.buyers.create') }}" class="btn btn-primary btn-sm">{{ __('+ Thêm bên mua') }}</a>
    @endslot
@endcomponent

@include('tradepool::admin.partials.flash')

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.buyers'),
    'columns' => 'buyers',
    'filters' => ['search' => '', 'status' => '', 'buyer_type' => ''],
    'initialSort' => [['column' => 'quotes_count', 'dir' => 'desc']],
    'emptyText' => __('Chưa có bên mua nào.'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Tên đơn vị, người liên hệ, SĐT...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'status', 'label' => __('Trạng thái'), 'options' => $statuses])
                @include('tradepool::admin.partials.filter-select', ['key' => 'buyer_type', 'label' => __('Loại bên mua'), 'options' => $types])
            </div>
            @include('tradepool::admin.partials.filter-footer')
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0 overflow-hidden tabulator-daisy"><div x-ref="table"></div></div>
    </div>
</div>
@endsection

@include('tradepool::admin.partials.assets')

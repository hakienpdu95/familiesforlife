@extends('layouts.backend')
@section('title', __('Trade-Pool: Theo dõi 30/90'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Theo dõi 30/90 ngày'), 'subtitle' => __('Hàng đợi gọi điện: mốc quá hạn trả lời, mốc đã gửi link và mốc sắp đến hạn trong 7 ngày')])
@endcomponent

@include('tradepool::admin.partials.flash')

@if($disputedRows !== [])
<div class="card bg-base-100 border border-error/40 mb-5">
    <div class="card-body p-4">
        <h2 class="card-title text-base text-error">{{ __('Mốc có sai lệch cần xử lý') }}</h2>
        <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200" x-data="tradePoolLocalTable({{ Js::from(['columns' => 'disputes', 'data' => $disputedRows]) }})"><div x-ref="table"></div></div>
    </div>
</div>
@endif

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.followups'),
    'columns' => 'followups',
    'filters' => ['search' => '', 'status' => '', 'checkpoint' => ''],
    'emptyText' => __('Không có mốc nào cần xử lý.'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Mã thương vụ, sản phẩm, bên mua...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'status', 'label' => __('Trạng thái'), 'options' => $statuses, 'placeholder' => __('Cần xử lý')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'checkpoint', 'label' => __('Mốc'), 'options' => $checkpoints])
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

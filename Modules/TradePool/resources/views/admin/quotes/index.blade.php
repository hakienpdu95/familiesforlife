@extends('layouts.backend')
@section('title', __('Trade-Pool: Báo giá'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Báo giá'), 'subtitle' => __('Mỗi báo giá lưu bản chụp giá tại thời điểm xuất và đóng dấu tên bên mua nhận')])
    @slot('actions')
    <a href="{{ route('backend.trade-pool.quotes.create') }}" class="btn btn-primary btn-sm">{{ __('+ Tạo báo giá') }}</a>
    @endslot
@endcomponent

@include('tradepool::admin.partials.flash')

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.quotes'),
    'columns' => 'quotes',
    'filters' => ['search' => ''],
    'initialSort' => [['column' => 'created_at', 'dir' => 'desc']],
    'emptyText' => __('Chưa có báo giá nào.'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Mã báo giá hoặc tên bên mua...')])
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

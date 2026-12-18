@extends('layouts.backend')
@section('title', __('Trade-Pool: Thương vụ'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Thương vụ'), 'subtitle' => __('Mỗi thương vụ là một bên mua với nhiều cơ sở; doanh thu chỉ tính khi bên mua xác nhận giao nhận và thanh toán')])
    @slot('actions')
    <a href="{{ route('backend.trade-pool.deals.create') }}" class="btn btn-primary btn-sm">{{ __('+ Mở thương vụ') }}</a>
    @endslot
@endcomponent

@include('tradepool::admin.partials.flash')

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.deals'),
    'columns' => 'deals',
    'filters' => ['search' => '', 'status' => '', 'owner_id' => ''],
    'initialSort' => [['column' => 'updated_at', 'dir' => 'desc']],
    'emptyText' => __('Chưa có thương vụ nào.'),
]) }})">
    <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-7 gap-2 mb-4">
        @foreach($pipeline as $key => $stage)
        <button type="button" @click="setFilter('status', @js($key))"
                class="rounded-lg border bg-base-100 px-3 py-2 text-left transition-colors hover:border-primary"
                :class="filters.status === @js($key) ? 'border-primary ring-1 ring-primary' : 'border-base-200'">
            <span class="block text-xs text-base-content/60 truncate">{{ $stage['label'] }}</span>
            <span class="block text-xl font-semibold {{ $stage['count'] === 0 ? 'text-base-content/30' : '' }}">{{ $stage['count'] }}</span>
        </button>
        @endforeach
    </div>

    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Mã, bên mua hoặc sản phẩm...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'status', 'label' => __('Giai đoạn'), 'options' => $statuses])
                @include('tradepool::admin.partials.filter-select', ['key' => 'owner_id', 'label' => __('Người phụ trách'), 'options' => $owners])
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

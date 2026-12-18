@extends('layouts.backend')
@section('title', __('Trade-Pool: Cảnh báo'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Cảnh báo vận hành'), 'subtitle' => __('Quét hằng ngày lúc 09:00. Cảnh báo tự đóng khi nguyên nhân hết; bấm "Đã nhận" để ngừng nhắc lại.')])
@endcomponent

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.alerts'),
    'columns' => 'alerts',
    'filters' => ['search' => '', 'state' => '', 'type' => '', 'severity' => ''],
    'emptyText' => __('Không có cảnh báo nào.'),
]) }})">
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
    @foreach($types as $value => $label)
    <button type="button" class="card bg-base-100 text-left hover:ring-1 hover:ring-primary/40 transition" :class="filters.type === '{{ $value }}' && 'ring-1 ring-primary'" @click="setFilter('type', '{{ $value }}')">
        <div class="card-body p-4">
            <span class="text-xs text-base-content/60">{{ $label }}</span>
            <span class="text-2xl font-semibold {{ ($counts[$value] ?? 0) > 0 ? 'text-error' : 'text-base-content/40' }}">{{ $counts[$value] ?? 0 }}</span>
        </div>
    </button>
    @endforeach
</div>

    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Tên sản phẩm, cơ sở, mã thương vụ...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'state', 'label' => __('Tình trạng'), 'options' => $states, 'placeholder' => __('Đang mở')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'type', 'label' => __('Loại'), 'options' => $types])
                @include('tradepool::admin.partials.filter-select', ['key' => 'severity', 'label' => __('Mức'), 'options' => $severities])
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

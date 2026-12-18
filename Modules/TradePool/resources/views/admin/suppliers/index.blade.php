@extends('layouts.backend')
@section('title', __('Trade-Pool: Nhà cung cấp'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Nhà cung cấp B2B'), 'subtitle' => __('Cơ sở OCOP/CNNT tham gia gom nhóm tiêu thụ')])
    @slot('actions')
    <a href="{{ route('backend.trade-pool.suppliers.create') }}" class="btn btn-primary btn-sm">{{ __('+ Thêm cơ sở') }}</a>
    @endslot
@endcomponent

@include('tradepool::admin.partials.flash')

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.suppliers'),
    'columns' => 'suppliers',
    'filters' => ['search' => '', 'eligibility' => '', 'province_code' => ''],
    'initialSort' => [['column' => 'last_headroom_at', 'dir' => 'desc']],
    'emptyText' => __('Chưa có cơ sở nào. Bấm "+ Thêm cơ sở" để chọn từ danh sách chủ thể OCOP.'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Tên cơ sở...')])
                @include('tradepool::admin.partials.filter-select', ['key' => 'eligibility', 'label' => __('Trạng thái'), 'options' => $eligibilities])
                @include('tradepool::admin.partials.filter-select', ['key' => 'province_code', 'label' => __('Tỉnh/thành'), 'options' => $provinces])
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

@extends('layouts.backend')
@section('title', __('Thêm cơ sở vào Trade-Pool'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Thêm cơ sở'), 'subtitle' => __('Chọn từ chủ thể OCOP đã có trong hệ thống — không tạo dữ liệu trùng')])
@endcomponent

@include('tradepool::admin.partials.flash')

<form method="POST" action="{{ route('backend.trade-pool.suppliers.store') }}" id="trade-pool-enroll-form" class="hidden">
    @csrf
    <input type="hidden" name="ocop_subject_id" id="trade-pool-enroll-id">
</form>

<div class="section-page" x-data="tradePoolList({{ Js::from([
    'apiUrl' => route('backend.api.trade-pool.enrollable-subjects'),
    'columns' => 'enrollable',
    'remote' => false,
    'filters' => ['search' => '', 'province_code' => ''],
    'emptyText' => __('Nhập tên hoặc chọn tỉnh/thành để tìm (chủ thể đã có hồ sơ B2B không hiện ở đây).'),
]) }})">
    <div class="card bg-base-100 mb-4">
        <div class="card-body filter-bar py-3 px-3">
            <div class="filter-grid">
                @include('tradepool::admin.partials.search-input', ['placeholder' => __('Tên chủ thể...')])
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

@push('scripts')
<script>
    window.tradePoolEnroll = function (id) {
        document.getElementById('trade-pool-enroll-id').value = id;
        document.getElementById('trade-pool-enroll-form').submit();
    };
</script>
@endpush

@extends('layouts.backend')
@section('title', __('Trade-Pool: Báo cáo'))

@php($F = \Modules\TradePool\Support\Format::class)
@php($s = $report['summary'])

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Báo cáo hiệu quả kết nối giao thương'), 'subtitle' => __('Chỉ dùng doanh thu đã được bên mua xác nhận; số chưa đối soát luôn ghi riêng. Bên mua được ẩn danh theo nhóm kênh.')])
    @slot('actions')
        <a href="{{ route('backend.trade-pool.reports.export', $filters->toQuery()) }}" class="btn btn-outline btn-sm">{{ __('Xuất Excel') }}</a>
        <a href="{{ route('backend.trade-pool.reports.pdf', $filters->toQuery()) }}" class="btn btn-primary btn-sm">{{ __('Tải PDF') }}</a>
    @endslot
@endcomponent

<form method="GET" class="card bg-base-100 mb-5">
    <div class="card-body p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <label class="form-control">
            <span class="label-text text-sm font-medium mb-1">{{ __('Từ ngày') }}</span>
            <input type="text" name="from" value="{{ $filters->from->toDateString() }}" class="input input-sm input-bordered w-full fp-init" placeholder="dd/mm/yyyy">
        </label>
        <label class="form-control">
            <span class="label-text text-sm font-medium mb-1">{{ __('Đến ngày') }}</span>
            <input type="text" name="to" value="{{ $filters->to->toDateString() }}" class="input input-sm input-bordered w-full fp-init" placeholder="dd/mm/yyyy">
        </label>
        <label class="form-control">
            <span class="label-text text-sm font-medium mb-1">{{ __('Tỉnh/thành của cơ sở') }}</span>
            <select name="province_code" class="select select-sm select-bordered w-full" data-ts>
                <option value="">{{ __('Tất cả') }}</option>
                @foreach($provinces as $code => $name)<option value="{{ $code }}" @selected($filters->provinceCode === $code)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label class="form-control">
            <span class="label-text text-sm font-medium mb-1">{{ __('Sự kiện xúc tiến') }}</span>
            <select name="campaign_activity_id" class="select select-sm select-bordered w-full" data-ts data-ts-keep-order>
                <option value="">{{ __('Tất cả') }}</option>
                @foreach($campaigns as $id => $title)<option value="{{ $id }}" @selected($filters->campaignActivityId === $id)>{{ $title }}</option>@endforeach
            </select>
        </label>
        <label class="form-control">
            <span class="label-text text-sm font-medium mb-1">{{ __('Loại bên mua') }}</span>
            <select name="buyer_type" class="select select-sm select-bordered w-full" data-ts>
                <option value="">{{ __('Tất cả') }}</option>
                @foreach($buyerTypes as $value => $label)<option value="{{ $value }}" @selected($filters->buyerType === $value)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <div class="flex gap-2">
            <button class="btn btn-primary btn-sm flex-1">{{ __('Xem') }}</button>
            <a href="{{ route('backend.trade-pool.reports.index') }}" class="btn btn-ghost btn-sm">{{ __('Đặt lại') }}</a>
        </div>
    </div>
    @if($errors->any())<div class="px-4 pb-3 text-sm text-error">{{ $errors->first() }}</div>@endif
</form>

<div class="grid grid-cols-2 lg:grid-cols-{{ $showFee ? 5 : 4 }} gap-3 mb-5">
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Doanh thu xác thực') }}</p>
        <p class="text-lg font-semibold text-success">{{ $F::vnd($s['verified']) }}</p>
        <p class="text-xs text-base-content/50">{{ __(':count đơn hàng', ['count' => $s['orders']]) }}</p>
    </div>
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Chưa đối soát') }}</p>
        <p class="text-lg font-semibold text-base-content/70">{{ $F::vnd($s['unreconciled']) }}</p>
        @if($s['disputed'] > 0)<p class="text-xs text-error">{{ __('Đang sai lệch: :amount', ['amount' => $F::vnd($s['disputed'])]) }}</p>@endif
    </div>
    @if($showFee)
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Phí thành công phải thu') }}</p>
        <p class="text-lg font-semibold">{{ $F::vnd($s['fee']) }}</p>
        <p class="text-xs text-base-content/50">{{ __('Nội bộ, không xuất ra báo cáo') }}</p>
    </div>
    @endif
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Tái đặt 30 / ổn định 90 ngày') }}</p>
        <p class="text-lg font-semibold">{{ $F::pct($report['repeat'][30]['rate'], 0) }} / {{ $F::pct($report['repeat'][90]['rate'], 0) }}</p>
        <p class="text-xs text-base-content/50">{{ __('Trên :a / :b hạng mục đủ tuổi', ['a' => $report['repeat'][30]['eligible'], 'b' => $report['repeat'][90]['eligible']]) }}</p>
    </div>
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Độ tươi dữ liệu dư địa') }}</p>
        <p class="text-lg font-semibold">{{ $F::pct($report['freshness']['rate'], 0) }}</p>
        <p class="text-xs text-base-content/50">{{ __(':fresh/:total SKU cập nhật trong :days ngày', ['fresh' => $report['freshness']['fresh'], 'total' => $report['freshness']['total'], 'days' => $report['freshness']['days']]) }}</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_380px] gap-5 mb-5 items-start">
    <div class="card bg-base-100">
        <div class="card-body p-4">
            <h2 class="card-title text-base">{{ __('Doanh thu theo tháng') }}</h2>
            <div class="h-72" data-trade-report-chart data-chart="{{ json_encode($report['monthly']) }}"></div>
        </div>
    </div>
    <div class="card bg-base-100">
        <div class="card-body p-4">
            <h2 class="card-title text-base">{{ __('Phễu chuyển đổi') }}</h2>
            <p class="text-xs text-base-content/60 -mt-1">{{ __(':items hạng mục mở trong kỳ (:deals thương vụ, :suppliers cơ sở, :buyers bên mua); :closed đã dừng/thay thế', ['items' => $s['items'], 'deals' => $s['deals'], 'suppliers' => $s['suppliers'], 'buyers' => $s['buyers'], 'closed' => $report['funnel']['closed']]) }}</p>
            <div class="space-y-2 mt-2">
                @foreach($report['funnel']['rows'] as $row)
                <div>
                    <div class="flex justify-between text-sm">
                        <span>{{ $row['label'] }}</span>
                        <span class="font-medium">{{ $row['reached'] }} @if($row['of_sample'] !== null)<span class="text-xs text-base-content/50">({{ $F::pct($row['of_sample'], 0) }})</span>@endif</span>
                    </div>
                    <div class="h-2 rounded bg-base-200 overflow-hidden"><div class="h-full bg-primary" style="width: {{ round(($row['of_total'] ?? 0) * 100, 1) }}%"></div></div>
                </div>
                @endforeach
            </div>
            <p class="text-xs text-base-content/50 mt-2">{{ __('Tỷ lệ trong ngoặc tính trên số hạng mục đã gửi mẫu (gồm cả hạng mục đi thẳng tới đơn thử).') }}</p>
        </div>
    </div>
</div>

@foreach([
    ['key' => 'suppliers', 'columns' => 'reportSuppliers', 'title' => __('Theo cơ sở cung ứng'), 'empty' => __('Chưa có số liệu trong kỳ.'), 'hide' => $showFee ? [] : ['fee']],
    ['key' => 'campaigns', 'columns' => 'reportCampaigns', 'title' => __('Theo sự kiện xúc tiến'), 'empty' => __('Chưa có thương vụ nào gắn sự kiện xúc tiến.'), 'hide' => []],
    ['key' => 'buyerGroups', 'columns' => 'reportBuyers', 'title' => __('Theo nhóm kênh bên mua (ẩn danh)'), 'empty' => __('Chưa có số liệu trong kỳ.'), 'hide' => []],
] as $table)
<div class="card bg-base-100 mb-5">
    <div class="card-body p-4">
        <h2 class="card-title text-base">{{ $table['title'] }}</h2>
        @if($table['key'] === 'buyerGroups')
        <p class="text-xs text-base-content/60 -mt-1">{{ __('Nhóm có dưới :min bên mua được gộp lên cấp loại bên mua để tránh suy ngược danh tính. Chỉ bên mua đã đồng ý công khai mới hiện tên.', ['min' => config('tradepool.report.min_group_size')]) }}</p>
        @endif
        <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200" x-data="tradePoolLocalTable({{ Js::from(['columns' => $table['columns'], 'data' => $report[$table['key']], 'hide' => $table['hide'], 'emptyText' => $table['empty']]) }})"><div x-ref="table"></div></div>
    </div>
</div>
@endforeach

<p class="text-xs text-base-content/50">{{ __('Lập lúc :time. Doanh thu tính theo ngày phát sinh mốc đơn hàng trong kỳ; phễu và nhóm tính theo hạng mục mở trong kỳ; tái đặt tính theo hạng mục có đơn thử trong kỳ và đã đủ 30/90 ngày.', ['time' => format_datetime($report['generated_at'])]) }}</p>
@endsection

@include('tradepool::admin.partials.assets')
@push('scripts')
@vite(['resources/js/modules/echarts.js'], 'build/backend')
@endpush

@extends('layouts.backend')
@section('title', __('Thương vụ :code', ['code' => $deal->code]))

@php($F = \Modules\TradePool\Support\Format::class)

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-5">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold text-base-content">{{ __('Thương vụ :code', ['code' => $deal->code]) }}</h1>
        <div class="flex flex-wrap items-center gap-2 mt-1 text-sm">
            <span class="badge {{ $deal->status->badgeClass() }}">{{ $deal->status->label() }}</span>
            <a href="{{ route('backend.trade-pool.buyers.edit', $deal->buyerProfile) }}" class="link link-hover font-medium">{{ $deal->buyerProfile->organization_name }}</a>
            @if($deal->quote)<span class="text-base-content/50">· {{ __('từ báo giá') }} <a href="{{ route('backend.trade-pool.quotes.show', $deal->quote) }}" class="link link-hover font-mono">{{ $deal->quote->code }}</a></span>@endif
            @if($deal->campaignActivity)<span class="text-base-content/50">· {{ $deal->campaignActivity->title }}</span>@endif
        </div>
    </div>
</div>

@include('tradepool::admin.partials.flash')

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Doanh thu xác thực') }}</p>
        <p class="text-lg font-semibold text-success">{{ $F::vnd($metrics['verified_revenue']) }}</p>
    </div>
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Chưa đối soát') }}</p>
        <p class="text-lg font-semibold text-base-content/70">{{ $F::vnd($metrics['unreconciled_revenue']) }}</p>
    </div>
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Phí thành công phải thu') }}</p>
        <p class="text-lg font-semibold">{{ $F::vnd($metrics['fee_due']) }}</p>
    </div>
    <div class="rounded-lg bg-base-100 border border-base-200 p-3">
        <p class="text-xs text-base-content/60">{{ __('Đơn hàng / thỏa thuận') }}</p>
        <p class="text-lg font-semibold">{{ $metrics['orders'] }} / {{ $metrics['agreements'] }}</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
    <div class="min-w-0 space-y-6">
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Hạng mục') }}</h2>
                <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200" x-data="tradePoolLocalTable({{ Js::from([
                    'columns' => 'dealItems',
                    'data' => $itemRows,
                    'emptyText' => __('Chưa có hạng mục. Thêm sản phẩm ở khung bên dưới.'),
                ]) }})"><div x-ref="table"></div></div>

                <form method="POST" action="{{ route('backend.trade-pool.deal-items.store', $deal) }}" class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_150px_110px_auto] gap-2 items-end mt-4">
                    @csrf
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Thêm sản phẩm') }}</span>
                        <select name="ocop_product_id" data-ts required class="select select-sm select-bordered" data-ts-placeholder="{{ __('Gõ để tìm...') }}">
                            <option value="">{{ __('Gõ để tìm...') }}</option>
                            @foreach($productOptions as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Đơn giá chốt') }}</span>
                        <input type="number" step="1" min="0" name="agreed_unit_price" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Phí riêng (%)') }}</span>
                        <input type="number" step="0.01" min="0" max="100" name="success_fee_rate" class="input input-sm input-bordered">
                    </label>
                    <button class="btn btn-sm btn-outline">{{ __('Thêm') }}</button>
                </form>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('backend.trade-pool.deals.update', $deal) }}" class="card bg-base-100 border border-base-200 xl:sticky xl:top-4">
        @csrf
        @method('PUT')
        <div class="card-body space-y-1">
            <h2 class="card-title text-base">{{ __('Thông tin thương vụ') }}</h2>
            <div class="grid grid-cols-1 gap-3">
                @include('tradepool::admin.deals._fields', ['deal' => $deal])
            </div>
            <button class="btn btn-primary btn-sm mt-2">{{ __('Lưu') }}</button>
        </div>
    </form>
</div>
@endsection

@include('tradepool::admin.partials.assets')

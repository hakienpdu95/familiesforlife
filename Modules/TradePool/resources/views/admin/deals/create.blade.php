@extends('layouts.backend')
@section('title', __('Mở thương vụ'))

@section('content')
@component('tradepool::admin.partials.nav', ['title' => __('Mở thương vụ'), 'subtitle' => __('Chọn bên mua đã xác minh; có thể lấy sẵn danh sách sản phẩm và đơn giá từ một báo giá')])
@endcomponent

@include('tradepool::admin.partials.flash')

<form method="POST" action="{{ route('backend.trade-pool.deals.store') }}" class="card bg-base-100 border border-base-200 max-w-4xl">
    @csrf
    <div class="card-body">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="form-control">
                <span class="label-text text-sm font-medium mb-1">{{ __('Bên mua') }} <span class="text-error">*</span></span>
                <select name="buyer_profile_id" data-ts required class="select select-sm select-bordered" data-ts-placeholder="{{ __('— Chọn bên mua —') }}">
                    <option value="">{{ __('— Chọn bên mua —') }}</option>
                    @foreach($buyers as $b)
                    <option value="{{ $b->id }}" @selected((int) old('buyer_profile_id', $selectedQuote?->buyer_profile_id) === $b->id)>{{ $b->organization_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-control">
                <span class="label-text text-sm font-medium mb-1">{{ __('Từ báo giá') }}</span>
                <select name="trade_quote_id" data-ts data-ts-keep-order class="select select-sm select-bordered" data-ts-placeholder="{{ __('— Không dùng báo giá —') }}">
                    <option value="">{{ __('— Không dùng báo giá —') }}</option>
                    @foreach($quotes as $q)
                    <option value="{{ $q->id }}" @selected((int) old('trade_quote_id', $selectedQuote?->id) === $q->id)>{{ $q->code }} · {{ $buyers->firstWhere('id', $q->buyer_profile_id)?->organization_name }} · {{ \Modules\TradePool\Support\Format::vnd($q->total_amount) }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-base-content/50 mt-1">{{ __('Báo giá phải của đúng bên mua đã chọn; đơn giá trong báo giá thành đơn giá chốt ban đầu.') }}</span>
            </label>
            <label class="form-control md:col-span-2">
                <span class="label-text text-sm font-medium mb-1">{{ __('Thêm sản phẩm') }}</span>
                <select name="product_ids[]" multiple data-ts class="select select-sm select-bordered" data-ts-placeholder="{{ __('Gõ để tìm sản phẩm của cơ sở đủ điều kiện...') }}">
                    @foreach($productOptions as $id => $label)
                    <option value="{{ $id }}" @selected(in_array($id, array_map('intval', (array) old('product_ids', [])), true))>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            @include('tradepool::admin.deals._fields', ['deal' => null])
        </div>
        <div class="flex justify-end mt-4">
            <button class="btn btn-primary btn-sm">{{ __('Mở thương vụ') }}</button>
        </div>
    </div>
</form>
@endsection

@include('tradepool::admin.partials.assets')

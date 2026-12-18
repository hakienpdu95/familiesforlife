@extends('layouts.mobile')
@section('title', __('Cập nhật hàng sẵn sàng'))
@section('subtitle', $subjectName)

@section('content')
@if(session('success'))
<div class="alert alert-success text-sm mb-4">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert alert-error text-sm mb-4">{{ $errors->first() }}</div>
@endif

<p class="text-sm text-base-content/70 mb-4">{{ __('Chọn tình trạng từng sản phẩm và nhập số lượng còn có thể bán sỉ. Mất chưa tới 30 giây.') }}</p>

<form method="POST" action="{{ $storeUrl }}" class="space-y-3">
    @csrf
    @forelse($products as $p)
    @php($latest = $p->latestHeadroom)
    <div class="card bg-base-100 shadow-sm" x-data="{ a: @js(old('entries.'.$p->uuid.'.availability', $latest?->availability?->value)) }">
        <div class="card-body p-4 gap-3">
            <div>
                <p class="font-semibold">{{ $p->ocopProduct?->name }}</p>
                <p class="text-xs text-base-content/60">
                    @if($latest)
                        {{ __('Cập nhật gần nhất: :time — :state', ['time' => format_datetime($latest->created_at), 'state' => $latest->availability->label()]) }}@if($latest->available_qty !== null), {{ \Modules\TradePool\Support\Format::qty($latest->available_qty) }} {{ $p->unit }}@endif
                    @else
                        {{ __('Chưa cập nhật lần nào') }}
                    @endif
                </p>
            </div>
            <div class="grid grid-cols-3 gap-2">
                @foreach($availabilities as $av)
                <label class="cursor-pointer">
                    <input type="radio" name="entries[{{ $p->uuid }}][availability]" value="{{ $av->value }}" class="peer hidden" x-model="a">
                    <span class="btn btn-sm w-full {{ match ($av->value) { 'available' => 'peer-checked:btn-success', 'low' => 'peer-checked:btn-warning', default => 'peer-checked:btn-error' } }}">{{ $av->label() }}</span>
                </label>
                @endforeach
            </div>
            <div class="grid grid-cols-2 gap-2" x-show="a && a !== 'out_of_season'" x-cloak>
                <label class="form-control">
                    <span class="label-text text-xs mb-1">{{ __('Số lượng (:unit)', ['unit' => $p->unit]) }}</span>
                    <input type="number" inputmode="decimal" step="0.01" min="0" name="entries[{{ $p->uuid }}][available_qty]" value="{{ old('entries.'.$p->uuid.'.available_qty') }}" class="input input-bordered input-sm w-full">
                </label>
                <label class="form-control">
                    <span class="label-text text-xs mb-1">{{ __('Đủ hàng đến') }}</span>
                    <input type="text" name="entries[{{ $p->uuid }}][valid_until]" value="{{ old('entries.'.$p->uuid.'.valid_until') }}" data-fp-min="today" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-bordered input-sm w-full fp-init">
                </label>
            </div>
        </div>
    </div>
    @empty
    <div class="alert text-sm">{{ __('Chưa có sản phẩm nào được niêm yết. Vui lòng liên hệ đầu mối.') }}</div>
    @endforelse

    @if($products->isNotEmpty())
    <button class="btn btn-primary w-full">{{ __('Lưu cập nhật') }}</button>
    @endif
</form>

<p class="text-xs text-base-content/50 mt-6 text-center">{{ __('Link riêng cho cơ sở, hiệu lực đến :time. Vui lòng không chuyển tiếp.', ['time' => format_datetime($link->expires_at)]) }}</p>
@endsection

@include('tradepool::partials.datepicker')

@extends('layouts.mobile')
@section('title', __('Xác nhận giao nhận'))
@section('subtitle', $productName)

@php($F = \Modules\TradePool\Support\Format::class)

@section('content')
@if(session('success'))
<div class="alert alert-success text-sm mb-4">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert alert-error text-sm mb-4">{{ $errors->first() }}</div>
@endif

<div class="card bg-base-100 shadow-sm mb-4">
    <div class="card-body p-4 gap-1 text-sm">
        <p class="text-xs text-base-content/60">{{ __('Thương vụ :code', ['code' => $dealCode]) }} · {{ $isBuyer ? __('Nhà cung cấp: :name', ['name' => $counterpartName]) : __('Bên mua: :name', ['name' => $counterpartName]) }}</p>
        <p class="font-semibold text-base">{{ $milestone->type->label() }} · {{ format_date($milestone->occurred_on) }}</p>
        @if($isOrder)
        <div class="grid grid-cols-2 gap-2 mt-2">
            <div><span class="text-xs text-base-content/50 block">{{ __('Số lượng đặt') }}</span>{{ $F::qty($milestone->ordered_qty) }} {{ $unit }}</div>
            <div><span class="text-xs text-base-content/50 block">{{ __('Đã giao (theo platform)') }}</span>{{ $F::qty($milestone->delivered_qty) }} {{ $unit }}</div>
            <div><span class="text-xs text-base-content/50 block">{{ __('Giá trị đơn') }}</span>{{ $F::vnd($milestone->amount) }}</div>
            <div><span class="text-xs text-base-content/50 block">{{ __('Đã thanh toán (theo platform)') }}</span>{{ $F::vnd($milestone->paid_amount) }}</div>
        </div>
        @endif
        @if($existing)
        <p class="text-xs text-base-content/60 mt-2">{{ __('Bạn đã trả lời lúc :time: :decision. Gửi lại sẽ thay câu trả lời cũ.', ['time' => format_datetime($existing->updated_at), 'decision' => $existing->decision->label()]) }}</p>
        @endif
    </div>
</div>

<form method="POST" action="{{ $storeUrl }}" class="space-y-4" x-data="{ decision: @js(old('decision', $existing?->decision?->value ?? 'confirmed')), rating: @js((int) old('quality_rating', $existing?->quality_rating ?? 0)) }">
    @csrf
    <div class="grid grid-cols-2 gap-2">
        @foreach($decisions as $value => $label)
        <label class="btn h-auto py-3" :class="decision === @js($value) ? @js($value === 'confirmed' ? 'btn-success' : 'btn-error') : 'btn-outline'">
            <input type="radio" name="decision" value="{{ $value }}" x-model="decision" class="hidden">
            {{ $value === 'confirmed' ? __('Đúng như trên') : __('Có sai lệch') }}
        </label>
        @endforeach
    </div>

    @if($isOrder)
    <div class="grid grid-cols-2 gap-3">
        <label class="form-control">
            <span class="label-text text-sm mb-1">{{ $isBuyer ? __('Số lượng thực nhận') : __('Số lượng thực giao') }}</span>
            <input type="number" step="0.01" min="0" inputmode="decimal" name="confirmed_qty" value="{{ old('confirmed_qty', $existing?->confirmed_qty !== null ? (float) $existing->confirmed_qty : ($milestone->delivered_qty !== null ? (float) $milestone->delivered_qty : null)) }}" class="input input-bordered">
        </label>
        <label class="form-control">
            <span class="label-text text-sm mb-1">{{ $isBuyer ? __('Số tiền đã trả') : __('Số tiền đã nhận') }}</span>
            <input type="number" step="1" min="0" inputmode="numeric" name="confirmed_amount" value="{{ old('confirmed_amount', $existing?->confirmed_amount !== null ? (float) $existing->confirmed_amount : ($milestone->paid_amount !== null ? (float) $milestone->paid_amount : null)) }}" class="input input-bordered">
        </label>
    </div>
    @if($isBuyer)
    <div>
        <span class="label-text text-sm">{{ __('Chất lượng lô hàng') }}</span>
        <input type="hidden" name="quality_rating" :value="rating || ''">
        <div class="flex gap-1 mt-1">
            @for($i = 1; $i <= 5; $i++)
            <button type="button" class="text-3xl leading-none" :class="rating >= {{ $i }} ? 'text-warning' : 'text-base-content/20'" @click="rating = {{ $i }}" aria-label="{{ __(':n sao', ['n' => $i]) }}">★</button>
            @endfor
        </div>
    </div>
    @endif
    @endif

    <label class="form-control">
        <span class="label-text text-sm mb-1" x-text="decision === 'disputed' ? @js(__('Sai lệch ở đâu? (bắt buộc)')) : @js(__('Ghi chú (không bắt buộc)'))"></span>
        <textarea name="comment" rows="3" maxlength="1000" class="textarea textarea-bordered w-full" :required="decision === 'disputed'">{{ old('comment', $existing?->comment) }}</textarea>
    </label>

    <button class="btn btn-primary w-full">{{ __('Gửi xác nhận') }}</button>
    <p class="text-xs text-center text-base-content/50">{{ __('Thông tin chỉ dùng để đối soát giữa hai bên và platform.') }}</p>
</form>
@endsection

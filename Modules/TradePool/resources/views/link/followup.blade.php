@extends('layouts.mobile')
@section('title', __('Tình hình tái đặt hàng'))
@section('subtitle', $productName)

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
        <p class="font-semibold text-base">{{ $followup->checkpoint->label() }}</p>
        <p>{{ __('Đơn thử ngày :date · đã có :count đơn, gần nhất ngày :last.', ['date' => format_date($firstTrialOn), 'count' => $ordersCount, 'last' => format_date($lastOrderOn)]) }}</p>
        @if($followup->answered_at)
        <p class="text-xs text-base-content/60 mt-1">{{ __('Đã trả lời lúc :time. Gửi lại sẽ thay câu trả lời cũ.', ['time' => format_datetime($followup->answered_at)]) }}</p>
        @endif
    </div>
</div>

<form method="POST" action="{{ $storeUrl }}" class="space-y-4" x-data="{ reordered: @js((string) old('reordered', $followup->reordered === null ? '' : (int) $followup->reordered)) }">
    @csrf
    <p class="text-sm font-medium">{{ $isBuyer ? __('Sau đơn thử, bên bạn đã đặt lại hàng chưa?') : __('Sau đơn thử, bên mua đã đặt lại hàng chưa?') }}</p>
    <div class="grid grid-cols-2 gap-2">
        <label class="btn h-auto py-3" :class="reordered === '1' ? 'btn-success' : 'btn-outline'">
            <input type="radio" name="reordered" value="1" x-model="reordered" class="hidden"> {{ __('Đã đặt lại') }}
        </label>
        <label class="btn h-auto py-3" :class="reordered === '0' ? 'btn-warning' : 'btn-outline'">
            <input type="radio" name="reordered" value="0" x-model="reordered" class="hidden"> {{ __('Chưa') }}
        </label>
    </div>

    <div x-show="reordered === '0'" x-cloak class="space-y-2">
        <p class="text-sm">{{ __('Lý do chính:') }}</p>
        <div class="grid grid-cols-2 gap-2">
            @foreach($blockers as $value => $label)
            <label class="flex items-center gap-2 rounded-lg border border-base-300 p-2.5 text-sm">
                <input type="radio" name="blocker" value="{{ $value }}" class="radio radio-sm" @checked(old('blocker', $followup->blocker?->value) === $value)> {{ $label }}
            </label>
            @endforeach
        </div>
    </div>

    <label class="form-control">
        <span class="label-text text-sm mb-1">{{ __('Ghi chú (không bắt buộc)') }}</span>
        <textarea name="blocker_note" rows="3" maxlength="1000" class="textarea textarea-bordered w-full">{{ old('blocker_note', $followup->blocker_note) }}</textarea>
    </label>

    <button class="btn btn-primary w-full" :disabled="reordered === ''">{{ __('Gửi') }}</button>
</form>
@endsection

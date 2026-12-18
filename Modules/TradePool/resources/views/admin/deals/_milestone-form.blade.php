@php($isOrderDefault = $milestone ? $milestone->type === \Modules\TradePool\Enums\MilestoneType::ORDER : old('type', 'order') === 'order')
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-3"
      x-data="{ type: @js($milestone?->type?->value ?? old('type', 'order')) }">
    @csrf
    @if($milestone) @method('PUT') @endif
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @unless($milestone)
        <label class="form-control col-span-2 md:col-span-1">
            <span class="label-text text-xs font-medium mb-1">{{ __('Loại mốc') }}</span>
            <select name="type" data-ts required x-model="type" class="select select-sm select-bordered">
                @foreach($milestoneTypes as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @endunless
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Ngày diễn ra') }}</span>
            <input type="text" name="occurred_on" required value="{{ $milestone?->occurred_on?->toDateString() ?? old('occurred_on', now()->toDateString()) }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
        </label>
        <template x-if="type === 'order'">
            <label class="form-control">
                <span class="label-text text-xs font-medium mb-1">{{ __('SL đặt (:unit)', ['unit' => $item->unit]) }}</span>
                <input type="number" step="0.01" min="0" name="ordered_qty" value="{{ $milestone?->ordered_qty !== null ? (float) $milestone->ordered_qty : old('ordered_qty') }}" class="input input-sm input-bordered">
            </label>
        </template>
        <template x-if="type === 'order'">
            <label class="form-control">
                <span class="label-text text-xs font-medium mb-1">{{ __('Giá trị đơn') }}</span>
                <input type="number" step="1" min="0" name="amount" value="{{ $milestone?->amount !== null ? (float) $milestone->amount : old('amount') }}" placeholder="{{ $item->agreed_unit_price !== null ? __('Tự tính theo đơn giá chốt') : '' }}" class="input input-sm input-bordered">
            </label>
        </template>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3" x-show="type === 'order'" @if(! $isOrderDefault) x-cloak @endif>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Giao hàng') }}</span>
            <select name="delivery_status" data-ts data-ts-no-clear class="select select-sm select-bordered">
                @foreach($deliveryStatuses as $value => $label)
                <option value="{{ $value }}" @selected(($milestone?->delivery_status?->value ?? old('delivery_status', 'pending')) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('SL đã giao') }}</span>
            <input type="number" step="0.01" min="0" name="delivered_qty" value="{{ $milestone?->delivered_qty !== null ? (float) $milestone->delivered_qty : old('delivered_qty') }}" class="input input-sm input-bordered">
        </label>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('SL trả lại') }}</span>
            <input type="number" step="0.01" min="0" name="rejected_qty" value="{{ $milestone?->rejected_qty !== null ? (float) $milestone->rejected_qty : old('rejected_qty') }}" class="input input-sm input-bordered">
        </label>
        <div></div>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Thanh toán') }}</span>
            <select name="payment_status" data-ts data-ts-no-clear class="select select-sm select-bordered">
                @foreach($paymentStatuses as $value => $label)
                <option value="{{ $value }}" @selected(($milestone?->payment_status?->value ?? old('payment_status', 'unpaid')) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Đã thanh toán') }}</span>
            <input type="number" step="1" min="0" name="paid_amount" value="{{ $milestone?->paid_amount !== null ? (float) $milestone->paid_amount : old('paid_amount') }}" class="input input-sm input-bordered">
        </label>
        <label class="form-control col-span-2">
            <span class="label-text text-xs font-medium mb-1">{{ __('Ảnh lô hàng trước xuất kho') }}</span>
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="file-input file-input-sm file-input-bordered w-full">
        </label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Chứng từ (phiếu giao nhận, hoá đơn, biên bản)') }}</span>
            <input type="file" name="evidence[]" multiple accept="application/pdf,image/jpeg,image/png,image/webp" class="file-input file-input-sm file-input-bordered w-full">
        </label>
        <label class="form-control">
            <span class="label-text text-xs font-medium mb-1">{{ __('Ghi chú') }}</span>
            <input type="text" name="note" maxlength="2000" value="{{ $milestone?->note ?? old('note') }}" class="input input-sm input-bordered">
        </label>
    </div>
    <div class="flex justify-end">
        <button class="btn btn-sm {{ $milestone ? 'btn-outline' : 'btn-primary' }}">{{ $milestone ? __('Lưu thay đổi') : __('Ghi mốc') }}</button>
    </div>
</form>

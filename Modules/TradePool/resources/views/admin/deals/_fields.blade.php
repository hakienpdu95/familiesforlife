<label class="form-control">
    <span class="label-text text-sm font-medium mb-1">{{ __('Người phụ trách') }}</span>
    <select name="owner_id" data-ts class="select select-sm select-bordered" data-ts-placeholder="{{ __('— Chọn —') }}">
        <option value="">{{ __('— Chọn —') }}</option>
        @foreach($owners as $id => $name)
        <option value="{{ $id }}" @selected((int) old('owner_id', $deal?->owner_id ?? auth()->id()) === (int) $id)>{{ $name }}</option>
        @endforeach
    </select>
</label>
<label class="form-control">
    <span class="label-text text-sm font-medium mb-1">{{ __('Tỷ lệ phí thành công (%)') }}</span>
    <input type="number" step="0.01" min="0" max="100" name="success_fee_rate" value="{{ old('success_fee_rate', $deal?->success_fee_rate) }}" placeholder="{{ __('Mặc định :rate%', ['rate' => $defaultFeeRate]) }}" class="input input-sm input-bordered">
    <span class="text-xs text-base-content/50 mt-1">{{ __('Để trống = dùng mặc định. Chỉ tính trên doanh thu đã được bên mua xác nhận.') }}</span>
</label>
<label class="form-control">
    <span class="label-text text-sm font-medium mb-1">{{ __('Sự kiện xúc tiến') }}</span>
    <select name="campaign_activity_id" data-ts data-ts-keep-order class="select select-sm select-bordered" data-ts-placeholder="{{ __('— Không gắn —') }}">
        <option value="">{{ __('— Không gắn —') }}</option>
        @foreach($campaignActivities as $id => $title)
        <option value="{{ $id }}" @selected((int) old('campaign_activity_id', $deal?->campaign_activity_id) === (int) $id)>{{ $title }}</option>
        @endforeach
    </select>
</label>
<label class="form-control">
    <span class="label-text text-sm font-medium mb-1">{{ __('Ngày ký MOU') }}</span>
    <input type="text" name="mou_signed_on" value="{{ old('mou_signed_on', $deal?->mou_signed_on?->toDateString()) }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
    <span class="text-xs text-base-content/50 mt-1">{{ __('Chỉ để tham khảo — MOU không tính là doanh số.') }}</span>
</label>
<label class="form-control col-span-full">
    <span class="label-text text-sm font-medium mb-1">{{ __('Ghi chú nội bộ') }}</span>
    <textarea name="note" rows="3" class="textarea textarea-bordered textarea-sm">{{ old('note', $deal?->note) }}</textarea>
</label>

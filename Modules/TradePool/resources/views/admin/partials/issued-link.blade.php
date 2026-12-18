@if(session('issued_link_url'))
<div class="alert bg-base-100 border border-primary/30 mb-4 block" x-data="{ copied: false }">
    <p class="text-sm font-medium">{{ __('Link xác nhận vừa tạo') }}@if(session('issued_link_label')) · <span class="text-base-content/60">{{ session('issued_link_label') }}</span>@endif</p>
    <div class="flex flex-col sm:flex-row gap-2 mt-2">
        <input type="text" readonly value="{{ session('issued_link_url') }}" class="input input-sm input-bordered w-full font-mono text-xs" x-ref="url" @focus="$event.target.select()">
        <button type="button" class="btn btn-sm btn-primary shrink-0"
                @click="navigator.clipboard.writeText($refs.url.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
            <span x-show="!copied">{{ __('Sao chép để gửi qua Zalo') }}</span>
            <span x-show="copied" x-cloak>{{ __('Đã sao chép') }}</span>
        </button>
    </div>
    <p class="text-xs text-base-content/50 mt-1">{{ __('Link chỉ dùng cho đúng một bên, hết hạn sau :days ngày; tạo link mới sẽ thu hồi link cũ.', ['days' => config('tradepool.link_ttl_days', 7)]) }}</p>
</div>
@endif

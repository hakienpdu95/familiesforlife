@extends('layouts.backend')
@section('title', $item->productName())

@php
    $F = \Modules\TradePool\Support\Format::class;
    $snap = $item->snapshot ?? [];
@endphp

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-5">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold text-base-content">{{ $item->productName() }}</h1>
        <div class="flex flex-wrap items-center gap-2 mt-1 text-sm">
            <span class="badge {{ $item->stage->badgeClass() }}">{{ $item->stage->label() }}</span>
            <span>{{ $item->subjectName() }}</span>
            <span class="text-base-content/50">· {{ __('thương vụ') }} <a href="{{ route('backend.trade-pool.deals.show', $deal) }}" class="link link-hover font-mono">{{ $deal->code }}</a> · {{ $deal->buyerProfile->organization_name }}</span>
        </div>
        @if($item->replacedBy)
        <p class="text-sm mt-2">{{ __('Đã thay bằng') }} <a href="{{ route('backend.trade-pool.deal-items.show', $item->replacedBy) }}" class="link">{{ $item->replacedBy->productName() }}</a> — {{ $item->dropped_reason?->label() }}@if($item->dropped_note): {{ $item->dropped_note }}@endif</p>
        @elseif($item->stage === \Modules\TradePool\Enums\DealStage::DROPPED)
        <p class="text-sm mt-2 text-base-content/70">{{ __('Đã dừng — :reason', ['reason' => $item->dropped_reason?->label()]) }}@if($item->dropped_note): {{ $item->dropped_note }}@endif</p>
        @endif
        @if($item->replaces)
        <p class="text-sm mt-1 text-base-content/60">{{ __('Thay thế cho') }} <a href="{{ route('backend.trade-pool.deal-items.show', $item->replaces) }}" class="link">{{ $item->replaces->productName() }}</a></p>
        @endif
    </div>
</div>

@include('tradepool::admin.partials.flash')
@include('tradepool::admin.partials.issued-link')

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    <div class="min-w-0 space-y-4">
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-lg bg-base-100 border border-base-200 p-3">
                <p class="text-xs text-base-content/60">{{ __('Doanh thu xác thực') }}</p>
                <p class="font-semibold text-success">{{ $F::vnd($metrics['verified_revenue']) }}</p>
            </div>
            <div class="rounded-lg bg-base-100 border border-base-200 p-3">
                <p class="text-xs text-base-content/60">{{ __('Chưa đối soát') }}</p>
                <p class="font-semibold text-base-content/70">{{ $F::vnd($metrics['unreconciled_revenue']) }}</p>
            </div>
            <div class="rounded-lg bg-base-100 border border-base-200 p-3">
                <p class="text-xs text-base-content/60">{{ __('Phí phải thu (:rate%)', ['rate' => $item->effectiveFeeRate()]) }}</p>
                <p class="font-semibold">{{ $F::vnd($metrics['fee_due']) }}</p>
            </div>
        </div>

        <h2 class="text-base font-semibold pt-2">{{ __('Diễn biến') }}</h2>

        @forelse($item->milestones as $m)
        @php($files = $m->media->sortBy('order_column'))
        <div id="milestone-{{ $m->uuid }}" class="card bg-base-100 border {{ $m->trust_level === \Modules\TradePool\Enums\TrustLevel::DISPUTED ? 'border-error' : 'border-base-200' }} scroll-mt-20">
            <div class="card-body p-4 gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge {{ $m->type->badgeClass() }}">{{ $m->type->label() }}@if($m->order_seq) #{{ $m->order_seq }}@endif</span>
                        <span class="text-sm font-medium">{{ format_date($m->occurred_on) }}</span>
                        @if($m->isTrialOrder())<span class="badge badge-sm badge-warning badge-outline">{{ __('Đơn thử') }}</span>@endif
                    </div>
                    <span class="badge badge-sm {{ $m->trust_level->badgeClass() }}">{{ $m->trust_level->label() }}</span>
                </div>

                @if($m->type === \Modules\TradePool\Enums\MilestoneType::ORDER)
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-sm">
                    <div><span class="text-xs text-base-content/50 block">{{ __('Đặt / giao / trả') }}</span>{{ $F::qty($m->ordered_qty) }} / {{ $F::qty($m->delivered_qty) }} / {{ $F::qty($m->rejected_qty) }} {{ $item->unit }}</div>
                    <div><span class="text-xs text-base-content/50 block">{{ __('Giá trị đơn') }}</span>{{ $F::vnd($m->amount) }}</div>
                    <div><span class="text-xs text-base-content/50 block">{{ __('Giao hàng') }}</span><span class="badge badge-sm {{ $m->delivery_status?->badgeClass() }}">{{ $m->delivery_status?->label() }}</span></div>
                    <div><span class="text-xs text-base-content/50 block">{{ __('Thanh toán') }}</span><span class="badge badge-sm {{ $m->payment_status?->badgeClass() }}">{{ $m->payment_status?->label() }}</span> {{ $F::vnd($m->paid_amount) }}</div>
                </div>
                @endif

                @if($m->note)<p class="text-sm text-base-content/70">{{ $m->note }}</p>@endif

                @if($files->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach($files as $file)
                    <a href="{{ route('backend.trade-pool.milestones.media', [$m, $file->uuid]) }}" target="_blank" rel="noopener" class="badge badge-ghost gap-1 text-xs">
                        {{ $file->collection_name === \Modules\TradePool\Models\DealMilestone::PHOTO_COLLECTION ? __('Ảnh') : __('Chứng từ') }}: {{ \Illuminate\Support\Str::limit($file->file_name, 28) }}
                    </a>
                    @endforeach
                </div>
                @endif

                <div class="rounded-lg bg-base-200/60 p-3 space-y-1.5">
                    <p class="text-xs font-medium text-base-content/60">{{ __('Xác nhận') }}</p>
                    @foreach([\Modules\TradePool\Enums\ConfirmationParty::ADMIN, \Modules\TradePool\Enums\ConfirmationParty::BUYER, \Modules\TradePool\Enums\ConfirmationParty::SUPPLIER] as $party)
                    @php($c = $m->confirmationBy($party))
                    <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
                        <span class="w-32 shrink-0 text-base-content/70">{{ $party->label() }}</span>
                        @if($c)
                            <span class="badge badge-sm {{ $c->decision->badgeClass() }}">{{ $c->decision->label() }}</span>
                            @if($c->confirmed_qty !== null)<span>{{ $F::qty($c->confirmed_qty) }} {{ $item->unit }}</span>@endif
                            @if($c->confirmed_amount !== null)<span>{{ $F::vnd($c->confirmed_amount) }}</span>@endif
                            @if($c->quality_rating)<span class="text-warning">{{ str_repeat('★', $c->quality_rating) }}</span>@endif
                            <span class="text-xs text-base-content/50">{{ format_datetime($c->updated_at) }} · {{ $c->access_link_id ? __('qua link') : ($c->user?->name ?? '') }}</span>
                            @if($c->comment)<span class="basis-full text-xs text-base-content/70 pl-34">{{ $c->comment }}</span>@endif
                        @else
                            <span class="text-xs text-base-content/40">{{ __('Chưa xác nhận') }}</span>
                        @endif
                    </div>
                    @endforeach
                </div>

                @if($item->isActive())
                <div class="space-y-2">
                    @include('tradepool::admin.deals._link-buttons', ['key' => 'm'.$m->id, 'route' => route('backend.trade-pool.milestones.links', $m)])
                    <details class="collapse collapse-arrow bg-base-200/40 rounded-lg">
                        <summary class="collapse-title text-sm min-h-0 py-2">{{ __('Sửa số liệu / thêm chứng từ') }}</summary>
                        <div class="collapse-content">
                            <p class="text-xs text-warning mb-2">{{ __('Đổi ngày, số lượng, tiền hoặc trạng thái sẽ huỷ xác nhận của bên mua/cơ sở để họ xác nhận lại.') }}</p>
                            @include('tradepool::admin.deals._milestone-form', ['milestone' => $m, 'action' => route('backend.trade-pool.milestones.update', $m)])
                        </div>
                    </details>
                    <details class="collapse collapse-arrow bg-base-200/40 rounded-lg">
                        <summary class="collapse-title text-sm min-h-0 py-2">{{ __('Đối soát của đầu mối (khi bên mua báo qua điện thoại)') }}</summary>
                        <div class="collapse-content">
                            <form method="POST" action="{{ route('backend.trade-pool.milestones.confirm', $m) }}" class="grid grid-cols-1 md:grid-cols-[160px_minmax(0,1fr)_auto] gap-2 items-end">
                                @csrf
                                <select name="decision" data-ts data-ts-no-clear class="select select-sm select-bordered">
                                    @foreach($decisions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="comment" maxlength="1000" placeholder="{{ __('Ghi rõ nguồn thông tin, điểm sai lệch...') }}" class="input input-sm input-bordered">
                                <button class="btn btn-sm btn-outline">{{ __('Ghi nhận') }}</button>
                            </form>
                            <p class="text-xs text-base-content/50 mt-1">{{ __('Xác nhận của đầu mối không làm mốc thành "đã xác thực" — chỉ bên mua mới xác thực được doanh thu.') }}</p>
                        </div>
                    </details>
                    <form method="POST" action="{{ route('backend.trade-pool.milestones.destroy', $m) }}" onsubmit="return confirm(@js(__('Xoá mốc này?')))" class="text-right">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-xs text-error">{{ __('Xoá mốc') }}</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
        @empty
        <p class="text-sm text-base-content/50">{{ __('Chưa có mốc nào.') }}</p>
        @endforelse

        @if($item->isActive())
        <div class="card bg-base-100 border border-primary/30">
            <div class="card-body p-4">
                <h3 class="font-semibold text-sm mb-1">{{ __('Ghi mốc mới') }}</h3>
                <p class="text-xs text-base-content/60 mb-2">{{ __('Giai đoạn tự cập nhật theo mốc: gửi mẫu → thỏa thuận → đơn thử (đơn đầu tiên) → tái đặt trong 30 ngày → ổn định 90 ngày.') }}</p>
                @include('tradepool::admin.deals._milestone-form', ['milestone' => null, 'action' => route('backend.trade-pool.milestones.store', $item)])
            </div>
        </div>
        @endif
    </div>

    <div class="space-y-4">
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body p-4 gap-2">
                <h2 class="card-title text-base">{{ __('Theo dõi 30/90 ngày') }}</h2>
                @if($item->first_trial_order_on)
                <p class="text-xs text-base-content/60">{{ __('Đơn thử ngày :date', ['date' => format_date($item->first_trial_order_on)]) }}</p>
                @endif
                @forelse($item->followups as $f)
                <div id="followup-{{ $f->uuid }}" class="rounded-lg border {{ $f->status === \Modules\TradePool\Enums\FollowupStatus::OVERDUE ? 'border-error' : 'border-base-200' }} p-3 space-y-2 scroll-mt-20">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-sm">{{ $f->checkpoint->label() }} · {{ format_date($f->due_on) }}</span>
                        <span class="badge badge-sm {{ $f->status->badgeClass() }}">{{ $f->status->label() }}</span>
                    </div>
                    @if($f->status === \Modules\TradePool\Enums\FollowupStatus::ANSWERED)
                    <p class="text-sm">{{ $f->reordered ? __('Đã tái đặt') : __('Chưa tái đặt: :reason', ['reason' => $f->blocker?->label()]) }}</p>
                    <p class="text-xs text-base-content/50">{{ $f->answered_by_party?->label() }} · {{ format_datetime($f->answered_at) }}@if($f->answeredBy) · {{ $f->answeredBy->name }}@endif</p>
                    @endif
                    @if($f->blocker_note)<p class="text-xs text-base-content/70">{{ $f->blocker_note }}</p>@endif

                    @if($item->isActive() && $f->status !== \Modules\TradePool\Enums\FollowupStatus::SKIPPED)
                    @include('tradepool::admin.deals._link-buttons', ['key' => 'f'.$f->id, 'route' => route('backend.trade-pool.followups.links', $f)])
                    <details class="collapse collapse-arrow bg-base-200/40 rounded-lg">
                        <summary class="collapse-title text-xs min-h-0 py-2">{{ $f->status === \Modules\TradePool\Enums\FollowupStatus::ANSWERED ? __('Sửa kết quả') : __('Nhập kết quả sau khi gọi') }}</summary>
                        <div class="collapse-content">
                            <form method="POST" action="{{ route('backend.trade-pool.followups.answer', $f) }}" class="space-y-2" x-data="{ reordered: @js($f->reordered === null ? '1' : ($f->reordered ? '1' : '0')) }">
                                @csrf
                                <div class="flex gap-4 text-sm">
                                    <label class="flex items-center gap-1.5"><input type="radio" name="reordered" value="1" x-model="reordered" class="radio radio-xs"> {{ __('Đã tái đặt') }}</label>
                                    <label class="flex items-center gap-1.5"><input type="radio" name="reordered" value="0" x-model="reordered" class="radio radio-xs"> {{ __('Chưa') }}</label>
                                </div>
                                <div x-show="reordered === '0'" x-cloak>
                                    <select name="blocker" data-ts class="select select-sm select-bordered w-full" data-ts-placeholder="{{ __('Lý do chưa tái đặt') }}">
                                        <option value="">{{ __('Lý do chưa tái đặt') }}</option>
                                        @foreach($blockers as $value => $label)
                                        <option value="{{ $value }}" @selected($f->blocker?->value === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <textarea name="blocker_note" rows="2" class="textarea textarea-bordered textarea-sm w-full" placeholder="{{ __('Ghi chú') }}">{{ $f->blocker_note }}</textarea>
                                <button class="btn btn-xs btn-primary">{{ __('Lưu kết quả') }}</button>
                            </form>
                            @if($f->status->isOpen())
                            <form method="POST" action="{{ route('backend.trade-pool.followups.skip', $f) }}" class="flex gap-2 mt-3">
                                @csrf
                                <input type="text" name="note" required maxlength="255" placeholder="{{ __('Lý do bỏ qua') }}" class="input input-xs input-bordered grow">
                                <button class="btn btn-xs btn-ghost">{{ __('Bỏ qua') }}</button>
                            </form>
                            @endif
                        </div>
                    </details>
                    @endif
                </div>
                @empty
                <p class="text-xs text-base-content/50">{{ __('Tự lên lịch khi có đơn thử đầu tiên.') }}</p>
                @endforelse
            </div>
        </div>

        <form method="POST" action="{{ route('backend.trade-pool.deal-items.update', $item) }}" class="card bg-base-100 border border-base-200">
            @csrf
            @method('PUT')
            <div class="card-body p-4 gap-3">
                <h2 class="card-title text-base">{{ __('Điều khoản hạng mục') }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Đơn giá chốt / :unit', ['unit' => $item->unit]) }}</span>
                        <input type="number" step="1" min="0" name="agreed_unit_price" value="{{ old('agreed_unit_price', $item->agreed_unit_price !== null ? (float) $item->agreed_unit_price : null) }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Phí riêng (%)') }}</span>
                        <input type="number" step="0.01" min="0" max="100" name="success_fee_rate" value="{{ old('success_fee_rate', $item->success_fee_rate) }}" placeholder="{{ $deal->effectiveFeeRate() }}" class="input input-sm input-bordered">
                    </label>
                </div>
                <label class="form-control">
                    <span class="label-text text-xs font-medium mb-1">{{ __('Mã chuyến gom') }}</span>
                    <input type="text" name="shipping_batch_code" maxlength="40" value="{{ old('shipping_batch_code', $item->shipping_batch_code) }}" class="input input-sm input-bordered font-mono">
                </label>
                <label class="form-control">
                    <span class="label-text text-xs font-medium mb-1">{{ __('Ghi chú giao nhận') }}</span>
                    <textarea name="delivery_note" rows="2" class="textarea textarea-bordered textarea-sm">{{ old('delivery_note', $item->delivery_note) }}</textarea>
                </label>
                <button class="btn btn-sm btn-primary">{{ __('Lưu') }}</button>
            </div>
        </form>

        <div class="card bg-base-100 border border-base-200">
            <div class="card-body p-4 gap-1 text-sm">
                <h2 class="card-title text-base">{{ __('Bản chụp sản phẩm') }}</h2>
                <p class="text-xs text-base-content/50 mb-1">{{ __('Chụp lúc :time — không đổi khi hồ sơ gốc thay đổi; chụp lại khi sang đơn thử.', ['time' => isset($snap['captured_at']) ? format_datetime(\Illuminate\Support\Carbon::parse($snap['captured_at'])) : '—']) }}</p>
                <div class="flex justify-between"><span class="text-base-content/60">{{ __('Sao OCOP') }}</span><span class="text-warning">{{ ! empty($snap['ocop_star']) ? str_repeat('★', (int) $snap['ocop_star']) : '—' }}</span></div>
                <div class="flex justify-between"><span class="text-base-content/60">{{ __('Quy cách') }}</span><span>{{ $snap['pack_spec'] ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-base-content/60">{{ __('Đơn tối thiểu') }}</span><span>{{ $F::qty($snap['moq'] ?? null) }} {{ $snap['unit'] ?? '' }}</span></div>
                <div class="flex justify-between"><span class="text-base-content/60">{{ __('Hạn chứng nhận OCOP') }}</span><span>{{ ! empty($snap['ocop_cert_expiry']) ? format_date(\Illuminate\Support\Carbon::parse($snap['ocop_cert_expiry'])) : '—' }}</span></div>
                <div class="flex justify-between"><span class="text-base-content/60">{{ __('Hạn chứng nhận ATTP') }}</span><span>{{ ! empty($snap['food_safety_cert_expiry']) ? format_date(\Illuminate\Support\Carbon::parse($snap['food_safety_cert_expiry'])) : '—' }}</span></div>
                @if(! empty($snap['price_tiers']))
                <div class="pt-1">
                    <span class="text-base-content/60 text-xs">{{ __('Bậc giá lúc chụp') }}</span>
                    @foreach($snap['price_tiers'] as $tier)
                    <div class="flex justify-between text-xs"><span>{{ $F::qty($tier['min_qty']) }}–{{ $tier['max_qty'] !== null ? $F::qty($tier['max_qty']) : '∞' }}</span><span>{{ $F::vnd($tier['unit_price']) }}</span></div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        @if($item->isActive())
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body p-4 gap-3">
                <h2 class="card-title text-base">{{ __('Đóng hạng mục') }}</h2>
                <form method="POST" action="{{ route('backend.trade-pool.deal-items.replace', $item) }}" class="space-y-2">
                    @csrf
                    <p class="text-xs font-medium">{{ __('Thay bằng cơ sở dự phòng') }}</p>
                    <select name="ocop_product_id" data-ts required class="select select-sm select-bordered w-full" data-ts-placeholder="{{ __('Chọn sản phẩm thay thế') }}">
                        <option value="">{{ __('Chọn sản phẩm thay thế') }}</option>
                        @foreach($productOptions as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <select name="dropped_reason" data-ts required class="select select-sm select-bordered" data-ts-placeholder="{{ __('Lý do') }}">
                            <option value="">{{ __('Lý do') }}</option>
                            @foreach($dropReasons as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="1" min="0" name="agreed_unit_price" placeholder="{{ __('Đơn giá mới') }}" class="input input-sm input-bordered">
                    </div>
                    <input type="text" name="dropped_note" maxlength="255" placeholder="{{ __('Ghi chú') }}" class="input input-sm input-bordered w-full">
                    <button class="btn btn-sm btn-outline w-full">{{ __('Thay thế') }}</button>
                </form>
                <div class="divider my-0 text-xs">{{ __('hoặc') }}</div>
                <form method="POST" action="{{ route('backend.trade-pool.deal-items.drop', $item) }}" class="space-y-2" onsubmit="return confirm(@js(__('Dừng hạng mục này? Các mốc theo dõi còn mở sẽ bị bỏ qua.')))">
                    @csrf
                    <select name="dropped_reason" data-ts required class="select select-sm select-bordered w-full" data-ts-placeholder="{{ __('Lý do dừng') }}">
                        <option value="">{{ __('Lý do dừng') }}</option>
                        @foreach($dropReasons as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="dropped_note" maxlength="255" placeholder="{{ __('Ghi chú') }}" class="input input-sm input-bordered w-full">
                    <button class="btn btn-sm btn-ghost text-error w-full">{{ __('Dừng hạng mục') }}</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@include('tradepool::admin.partials.assets')

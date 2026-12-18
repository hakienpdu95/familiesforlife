@extends('layouts.backend')
@section('title', $product->name.' — Trade-Pool')

@section('content')
@php($F = \Modules\TradePool\Support\Format::class)
<div class="mb-6">
    <h1 class="text-2xl font-bold text-base-content">{{ $product->name }}</h1>
    <div class="mt-2 flex flex-wrap gap-1.5">
        <span class="badge badge-sm badge-soft {{ $state->badgeClass() }}">{{ $state->label() }}</span>
        @if($profile?->is_listed)<span class="badge badge-sm badge-soft badge-success">{{ __('Đang niêm yết') }}</span>@endif
    </div>
</div>

@include('tradepool::admin.partials.flash')

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
    <form method="POST" action="{{ route('backend.trade-pool.products.update', $product) }}" class="card bg-base-100 border border-base-200">
        @csrf
        @method('PUT')
        <div class="card-body">
            <h2 class="card-title text-base">{{ __('Thông tin bán sỉ') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                <label class="flex items-center gap-2 md:col-span-2 cursor-pointer">
                    <input type="checkbox" name="is_listed" value="1" class="toggle toggle-sm toggle-success" @checked(old('is_listed', $profile?->is_listed))>
                    <span class="text-sm font-medium">{{ __('Niêm yết vào Pool (cho phép đối khớp & báo giá)') }}</span>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Đơn vị bán sỉ') }} <span class="text-error">*</span></span>
                    <input type="text" name="unit" value="{{ old('unit', $profile?->unit ?? 'hộp') }}" class="input input-sm input-bordered" required>
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Quy cách đóng gói') }}</span>
                    <input type="text" name="pack_spec" value="{{ old('pack_spec', $profile?->pack_spec) }}" placeholder="{{ __('VD: Hộp 500g, thùng 20 hộp') }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Đơn tối thiểu (MOQ)') }}</span>
                    <input type="number" step="0.01" min="0" name="moq" value="{{ old('moq', $profile?->moq) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Công suất tối đa/tháng') }}</span>
                    <input type="number" step="0.01" min="0" name="monthly_capacity" value="{{ old('monthly_capacity', $profile?->monthly_capacity) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Hạn sử dụng (ngày)') }}</span>
                    <input type="number" min="1" name="shelf_life_days" value="{{ old('shelf_life_days', $profile?->shelf_life_days) }}" placeholder="{{ $suggestedShelfLifeDays ? __('Tự tính: :d ngày', ['d' => $suggestedShelfLifeDays]) : '' }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Thời gian chuẩn bị hàng (ngày)') }}</span>
                    <input type="number" min="0" name="lead_time_days" value="{{ old('lead_time_days', $profile?->lead_time_days) }}" class="input input-sm input-bordered">
                </label>
                <label class="form-control">
                    <span class="label-text text-sm font-medium mb-1">{{ __('Điều kiện bảo quản') }}</span>
                    <select data-ts name="storage_class" class="select select-sm select-bordered">
                        @foreach($storageClasses as $sc)
                        <option value="{{ $sc->value }}" @selected(old('storage_class', $profile?->storage_class?->value ?? 'ambient') === $sc->value)>{{ $sc->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="md:col-span-2">
                    <span class="label-text text-sm font-medium">{{ __('Tháng có hàng (để trống = quanh năm)') }}</span>
                    @php($months = array_map('intval', old('season_months', $profile?->season_months ?? [])))
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        @for($m = 1; $m <= 12; $m++)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="season_months[]" value="{{ $m }}" class="peer hidden" @checked(in_array($m, $months, true))>
                            <span class="btn btn-xs peer-checked:btn-primary">{{ __('T:m', ['m' => $m]) }}</span>
                        </label>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="card-actions justify-end mt-3">
                <button class="btn btn-primary btn-sm">{{ __('Lưu') }}</button>
            </div>
        </div>
    </form>

    <div class="space-y-6">
        @if($profile)
        <form method="POST" action="{{ route('backend.trade-pool.headroom.store', $product) }}" class="card bg-base-100 border border-base-200">
            @csrf
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Ghi nhận dư địa') }}</h2>
                <p class="text-xs text-base-content/50 -mt-1">{{ __('Mỗi lần lưu là một bản ghi mới; lịch sử không bị ghi đè.') }}</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                    <div class="md:col-span-2 flex flex-wrap gap-2">
                        @foreach($availabilities as $a)
                        <label class="cursor-pointer">
                            <input type="radio" name="availability" value="{{ $a->value }}" class="peer hidden" @checked(old('availability', $profile->latestHeadroom?->availability?->value) === $a->value) required>
                            <span class="btn btn-sm peer-checked:btn-primary">{{ $a->label() }}</span>
                        </label>
                        @endforeach
                    </div>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Số lượng khả dụng (:unit)', ['unit' => $profile->unit]) }}</span>
                        <input type="number" step="0.01" min="0" name="available_qty" value="{{ old('available_qty') }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Đã cam kết kênh khác') }}</span>
                        <input type="number" step="0.01" min="0" name="committed_qty" value="{{ old('committed_qty') }}" class="input input-sm input-bordered">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Đủ hàng đến ngày') }}</span>
                        <input type="text" name="valid_until" value="{{ old('valid_until') }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
                    </label>
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Độ tin cậy dữ liệu') }}</span>
                        <select data-ts name="data_quality" class="select select-sm select-bordered">
                            @foreach($qualities as $q)<option value="{{ $q->value }}" @selected(old('data_quality', 'verified') === $q->value)>{{ $q->label() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="form-control md:col-span-2">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Ghi chú (nguồn: gọi điện, thăm cơ sở…)') }}</span>
                        <input type="text" name="note" value="{{ old('note') }}" class="input input-sm input-bordered">
                    </label>
                </div>
                <div class="card-actions justify-end mt-2"><button class="btn btn-primary btn-sm">{{ __('Ghi nhận') }}</button></div>
            </div>
        </form>

        @can('trade-pool.view-prices')
        @php($tiers = old('tiers', $profile->currentPriceTiers->map(fn ($t) => ['min_qty' => (float) $t->min_qty, 'max_qty' => $t->max_qty !== null ? (float) $t->max_qty : null, 'unit_price' => (float) $t->unit_price])->values()->all() ?: [['min_qty' => $profile->moq ? (float) $profile->moq : 1, 'max_qty' => null, 'unit_price' => null]]))
        <form method="POST" action="{{ route('backend.trade-pool.prices.store', $product) }}" class="card bg-base-100 border border-base-200"
              x-data="{ tiers: {{ Js::from(array_values($tiers)) }} }">
            @csrf
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Bảng giá sỉ theo bậc') }}</h2>
                <p class="text-xs text-base-content/50 -mt-1">{{ __('Lưu bảng mới sẽ đóng bảng giá hiện hành và giữ lại trong lịch sử. Bí mật kinh doanh — chỉ người có quyền xem giá thấy.') }}</p>
                @php($currentBasis = old('price_basis', $profile->currentPriceTiers->first()?->price_basis?->value ?? 'ex_works'))
                <div class="grid grid-cols-2 gap-3 mt-2">
                    @if($showPriceBasis)
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Cơ sở giá') }}</span>
                        <select data-ts name="price_basis" class="select select-sm select-bordered">
                            @foreach($priceBases as $b)<option value="{{ $b->value }}" @selected($currentBasis === $b->value)>{{ $b->label() }}</option>@endforeach
                        </select>
                    </label>
                    @else
                    <input type="hidden" name="price_basis" value="{{ $currentBasis }}">
                    @endif
                    <label class="form-control">
                        <span class="label-text text-xs font-medium mb-1">{{ __('Hiệu lực từ') }}</span>
                        <input type="text" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" placeholder="{{ __('dd/mm/yyyy') }}" class="input input-sm input-bordered fp-init">
                    </label>
                </div>
                <table class="table table-sm mt-2">
                    <thead><tr><th>{{ __('Từ (SL)') }}</th><th>{{ __('Đến (SL)') }}</th><th>{{ __('Đơn giá (đ/:unit)', ['unit' => $profile->unit]) }}</th><th></th></tr></thead>
                    <tbody>
                        <template x-for="(tier, i) in tiers" :key="i">
                            <tr>
                                <td><input type="number" step="0.01" min="0" class="input input-xs input-bordered w-24" :name="`tiers[${i}][min_qty]`" x-model="tier.min_qty" required></td>
                                <td><input type="number" step="0.01" min="0" class="input input-xs input-bordered w-24" :name="`tiers[${i}][max_qty]`" x-model="tier.max_qty" placeholder="∞"></td>
                                <td><input type="number" step="1" min="0" class="input input-xs input-bordered w-32" :name="`tiers[${i}][unit_price]`" x-model="tier.unit_price" required></td>
                                <td><button type="button" class="btn btn-ghost btn-xs text-error" @click="tiers.splice(i, 1)" x-show="tiers.length > 1">✕</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <div class="flex justify-between mt-2">
                    <button type="button" class="btn btn-ghost btn-xs" @click="tiers.push({ min_qty: null, max_qty: null, unit_price: null })" x-show="tiers.length < 10">{{ __('+ Thêm bậc') }}</button>
                    <button class="btn btn-primary btn-sm">{{ __('Lưu bảng giá') }}</button>
                </div>

                @if($priceHistory->isNotEmpty())
                <details class="mt-3">
                    <summary class="text-xs cursor-pointer text-base-content/60">{{ __('Lịch sử bảng giá (:n đợt)', ['n' => $priceHistory->count()]) }}</summary>
                    <div class="mt-2 space-y-2">
                        @foreach($priceHistory as $date => $group)
                        <div class="text-xs border border-base-200 rounded p-2">
                            <p class="font-medium">
                                {{ __('Từ :from', ['from' => format_date($date)]) }}
                                @if($group->first()->effective_to) {{ __('đến :to', ['to' => format_date($group->first()->effective_to)]) }} @else <span class="badge badge-xs badge-success">{{ __('Hiện hành') }}</span> @endif
                                <span class="text-base-content/50">@if($showPriceBasis)· {{ $group->first()->price_basis->label() }} @endif· {{ $group->first()->createdBy?->name }}</span>
                            </p>
                            @foreach($group as $t)
                            <span class="block">{{ $F::qty($t->min_qty) }} – {{ $t->max_qty !== null ? $F::qty($t->max_qty) : '∞' }}: <strong>{{ $F::vnd($t->unit_price) }}</strong></span>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                </details>
                @endif
            </div>
        </form>
        @endcan
        @else
        <div class="alert alert-info text-sm">{{ __('Lưu thông tin bán sỉ trước, sau đó mới ghi nhận dư địa và bảng giá.') }}</div>
        @endif
    </div>
</div>

@if($historyRows !== [])
<div class="card bg-base-100 border border-base-200 mt-6">
    <div class="card-body">
        <h2 class="card-title text-base">{{ __('Lịch sử dư địa') }}</h2>
        <div class="overflow-hidden tabulator-daisy rounded-lg border border-base-200" x-data="tradePoolLocalTable({{ Js::from(['columns' => 'headroomHistory', 'data' => $historyRows]) }})"><div x-ref="table"></div></div>
    </div>
</div>
@endif
@endsection

@include('tradepool::admin.partials.assets')

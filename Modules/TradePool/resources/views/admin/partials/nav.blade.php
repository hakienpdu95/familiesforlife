<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h1 class="text-2xl font-bold text-base-content">{{ $title }}</h1>
        @isset($subtitle)<p class="text-sm text-base-content/50 mt-0.5">{{ $subtitle }}</p>@endisset
    </div>
    <div class="flex flex-wrap items-center gap-2">
        {{ $actions ?? '' }}
    </div>
</div>
<div role="tablist" class="tabs tabs-border mb-5 overflow-x-auto whitespace-nowrap">
    @can('trade-pool.manage')
    <a role="tab" href="{{ route('backend.trade-pool.suppliers.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.suppliers.*', 'backend.trade-pool.products.*') ? 'tab-active' : '' }}">{{ __('Nhà cung cấp') }}</a>
    <a role="tab" href="{{ route('backend.trade-pool.headroom.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.headroom.*') ? 'tab-active' : '' }}">{{ __('Bản đồ dư địa') }}</a>
    <a role="tab" href="{{ route('backend.trade-pool.buyers.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.buyers.*') ? 'tab-active' : '' }}">{{ __('Bên mua') }}</a>
    @php($tpPendingAlerts = \Modules\TradePool\Models\TradeAlert::pendingCount())
    <a role="tab" href="{{ route('backend.trade-pool.alerts.index') }}" class="tab gap-1.5 {{ request()->routeIs('backend.trade-pool.alerts.*') ? 'tab-active' : '' }}">{{ __('Cảnh báo') }}@if($tpPendingAlerts > 0)<span class="badge badge-error badge-xs">{{ $tpPendingAlerts }}</span>@endif</a>
    @can('trade-pool.view-prices')
    <a role="tab" href="{{ route('backend.trade-pool.quotes.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.quotes.*') ? 'tab-active' : '' }}">{{ __('Báo giá') }}</a>
    <a role="tab" href="{{ route('backend.trade-pool.deals.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.deals.*', 'backend.trade-pool.deal-items.*') ? 'tab-active' : '' }}">{{ __('Thương vụ') }}</a>
    <a role="tab" href="{{ route('backend.trade-pool.followups.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.followups.*') ? 'tab-active' : '' }}">{{ __('Theo dõi 30/90') }}</a>
    @endcan
    @endcan
    @can('trade-pool.reports')
    <a role="tab" href="{{ route('backend.trade-pool.reports.index') }}" class="tab {{ request()->routeIs('backend.trade-pool.reports.*') ? 'tab-active' : '' }}">{{ __('Báo cáo') }}</a>
    @endcan
</div>

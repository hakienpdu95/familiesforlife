@push('styles')
    <x-tabulator-theme />
    @vite(['Modules/TradePool/resources/assets/sass/trade-pool.scss'], 'build/backend')
@endpush

@push('scripts')
    @vite([
        'resources/js/modules/tabulator.js',
        'resources/js/modules/tom-select.js',
        'Modules/TradePool/resources/assets/js/trade-pool.js',
    ], 'build/backend')
@endpush

@include('tradepool::partials.datepicker')

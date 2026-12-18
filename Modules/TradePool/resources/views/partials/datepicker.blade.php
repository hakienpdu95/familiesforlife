@once
@push('scripts')
    @vite(['resources/js/modules/flatpickr.js'], 'build/backend')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initAllDatePickers?.(document);
            document.querySelectorAll('input.fp-init[data-fp-min]').forEach((el) => el._flatpickr?.set('minDate', el.dataset.fpMin));
        });
    </script>
@endpush
@endonce

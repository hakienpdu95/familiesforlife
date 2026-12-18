<div class="flex justify-end">
    <button type="button" @click="reset()" x-show="hasFilters" x-cloak x-transition
            class="btn btn-ghost btn-sm gap-1.5 text-error mt-1">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        {{ __('Đặt lại') }}
    </button>
</div>

<div x-show="activeChips.length > 0" x-cloak x-transition class="flex flex-wrap gap-2 pt-3 mt-3 border-t border-base-200">
    <span class="text-xs text-base-content/40 self-center">{{ __('Đang lọc:') }}</span>
    <template x-for="chip in activeChips" :key="chip.key">
        <span class="badge badge-sm gap-1 cursor-pointer hover:badge-error transition-colors" @click="removeChip(chip.key)">
            <span x-text="chip.label"></span>
            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
        </span>
    </template>
</div>

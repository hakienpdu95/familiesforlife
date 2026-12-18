<div class="form-control filter-grid-wide">
    <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ __('Tìm kiếm') }}</span></label>
    <div class="input input-sm input-bordered flex items-center gap-2 bg-base-100">
        <svg class="w-3.5 h-3.5 text-base-content/40 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" x-model="filters.search" @input.debounce.350ms="onFilterChange()" placeholder="{{ $placeholder }}" class="grow bg-transparent outline-none text-sm">
    </div>
</div>

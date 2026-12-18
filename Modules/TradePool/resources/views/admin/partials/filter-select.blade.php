<div class="form-control">
    <label class="label py-0.5"><span class="label-text text-xs font-medium">{{ $label }}</span></label>
    <select data-ts data-filter="{{ $key }}" x-model="filters.{{ $key }}" @change="onFilterChange()"
            data-ts-placeholder="{{ $placeholder ?? __('Tất cả') }}" @isset($tree) data-ts-tree @endisset
            class="select select-sm select-bordered w-full">
        <option value="">{{ $placeholder ?? __('Tất cả') }}</option>
        @if(isset($tree))
            @foreach($options as ['category' => $c, 'depth' => $depth])
            <option value="{{ $c->id }}" data-depth="{{ $depth }}">{{ $c->name }}</option>
            @endforeach
        @else
            @foreach($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
        @endif
    </select>
</div>

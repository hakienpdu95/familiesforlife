<div class="flex flex-wrap items-center gap-2">
    @foreach($parties as $party)
    @php($active = $activeLinks->get($key.':'.$party->value))
    <div class="join">
        <span class="join-item btn btn-xs btn-ghost no-animation pointer-events-none">{{ $party->label() }}@if($active) <span class="badge badge-xs badge-success ml-1" title="{{ __('Link còn hiệu lực đến :time', ['time' => format_datetime($active->expires_at)]) }}">{{ __('đang mở') }}</span>@endif</span>
        @foreach($channels as $channel)
        <form method="POST" action="{{ $route }}" class="join-item">
            @csrf
            <input type="hidden" name="party" value="{{ $party->value }}">
            <input type="hidden" name="channel" value="{{ $channel->value }}">
            <button class="btn btn-xs btn-outline join-item">{{ $channel->value === 'email' ? __('Email') : __('Tạo link') }}</button>
        </form>
        @endforeach
    </div>
    @endforeach
</div>

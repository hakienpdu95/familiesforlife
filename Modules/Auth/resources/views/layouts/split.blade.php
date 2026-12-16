@extends('layouts.auth')

@section('body_class', 'bg-base-100 h-screen w-full overflow-hidden')

@section('content')
@php
    $spotlight ??= null;
    $slides = [
        ['title' => __('Hệ thống Quản trị Nội dung'), 'text' => __('Quản lý nội dung, dữ liệu và quy trình làm việc của tổ chức trên một nền tảng duy nhất.')],
        ['title' => __('AI Studio tích hợp'), 'text' => __('Khai thác ý tưởng, phân tích và sản xuất nội dung nhanh hơn với trợ lý AI.')],
        ['title' => __('Phân quyền linh hoạt'), 'text' => __('Kiểm soát truy cập theo vai trò, an toàn cho mọi phòng ban trong tổ chức.')],
    ];
    $hasPast = $spotlight && collect($spotlight['milestones'])->every(fn ($m) => $m['past']);
@endphp
<div class="grid h-screen w-full lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] xl:grid-cols-2" @if($spotlight) style="{{ $spotlight['style'] }}" @endif>

    @if($spotlight)
    <aside class="relative hidden overflow-hidden bg-(color:--brand-surface) text-(color:--brand-ink) lg:flex lg:flex-col">
        <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-16 w-full" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 70 C240 20 480 110 720 70 S1200 20 1440 60 V120 H0Z" fill="var(--brand-highlight)" opacity=".35"/>
            <path d="M0 85 C260 45 520 120 780 85 S1220 50 1440 80 V120 H0Z" fill="var(--brand-secondary)" opacity=".55"/>
            <path d="M0 100 C300 75 560 120 840 100 S1240 80 1440 98 V120 H0Z" fill="var(--color-primary)"/>
        </svg>
        <div class="pointer-events-none absolute -right-32 -top-32 size-96 rounded-full bg-(color:--brand-accent) opacity-[.07] blur-3xl"></div>

        <div class="relative flex flex-1 flex-col gap-6 overflow-y-auto px-12 pb-16 pt-8 xl:px-16 [@media(min-height:860px)]:gap-8 [@media(min-height:860px)]:pt-10">
            <div>
                @if($spotlight['badge'])
                <span class="inline-flex items-center gap-2 rounded-full bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-(color:--brand-ink)/15">
                    <span class="size-1.5 rounded-full bg-(color:--brand-accent)"></span>
                    {{ $spotlight['badge'] }}
                </span>
                @endif

                @if($spotlight['logo_url'])
                <img src="{{ $spotlight['logo_url'] }}" alt="{{ $spotlight['name'] }}"
                     width="{{ $spotlight['logo_width'] }}" height="{{ $spotlight['logo_height'] }}"
                     class="mt-6 h-auto max-h-44 w-auto max-w-full object-contain object-left">
                <h2 class="sr-only">{{ $spotlight['name'] }}</h2>
                @else
                <h2 class="mt-5 max-w-xl text-2xl font-bold leading-tight xl:text-3xl 2xl:text-4xl">{{ $spotlight['name'] }}</h2>
                @if($spotlight['theme'])
                <p class="mt-2 max-w-xl text-base font-semibold italic xl:text-lg text-(color:--brand-accent)">“{{ $spotlight['theme'] }}”</p>
                @endif
                @endif

                @if($spotlight['alt_name'])
                <p class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-(color:--brand-ink)/75 [@media(max-height:799px)]:hidden">{{ $spotlight['alt_name'] }}</p>
                @endif

                @if($spotlight['intro'])
                <p class="mt-4 max-w-xl text-sm leading-relaxed text-(color:--brand-ink)/85 [@media(max-height:859px)]:hidden">{{ $spotlight['intro'] }}</p>
                @endif
            </div>

            @if($spotlight['stats'])
            <dl class="grid max-w-xl gap-3" style="grid-template-columns: repeat({{ count($spotlight['stats']) }}, minmax(0, 1fr))">
                @foreach($spotlight['stats'] as $stat)
                <div class="flex flex-col rounded-box bg-white/80 px-3 py-3 2xl:px-4 ring-1 ring-(color:--brand-ink)/10">
                    <dd class="order-2 text-lg font-bold tracking-tight xl:text-xl 2xl:text-2xl">{{ $stat['value'] }}</dd>
                    <dt class="order-1 text-[0.65rem] font-semibold uppercase tracking-wider text-(color:--brand-ink)/75">{{ $stat['kind'] }}</dt>
                    <dd class="order-3 mt-0.5 text-xs leading-snug text-(color:--brand-ink)/80">{{ $stat['label'] }}</dd>
                </div>
                @endforeach
            </dl>
            @endif

            @if($spotlight['milestones'])
            <section class="max-w-xl" aria-labelledby="spotlight-milestones">
                <h3 id="spotlight-milestones" class="text-xs font-bold uppercase tracking-[0.2em]">
                    {{ $hasPast ? __('Các mốc gần nhất') : __('Sự kiện sắp tới') }}
                </h3>
                <ol class="mt-4 space-y-3 [@media(min-height:860px)]:space-y-4 border-l-2 border-(color:--brand-accent)/40 pl-5">
                    @foreach($spotlight['milestones'] as $m)
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1.5 size-2.5 rounded-full ring-4 ring-(color:--brand-surface) {{ $m['ongoing'] ? 'bg-(color:--brand-accent)' : 'bg-primary' }}"></span>
                        <p class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span>{{ $m['date'] }}</span>
                            @if($m['ongoing'])
                            <span class="rounded-full bg-primary px-2 py-0.5 text-[0.65rem] uppercase tracking-wide text-primary-content">{{ __('Đang diễn ra') }}</span>
                            @elseif($m['tentative'])
                            <span class="rounded-full bg-white px-2 py-0.5 text-[0.65rem] uppercase tracking-wide ring-1 ring-(color:--brand-ink)/20">{{ __('Dự kiến') }}</span>
                            @endif
                        </p>
                        <p class="mt-0.5 text-sm font-semibold leading-snug">{{ $m['title'] }}</p>
                        @if($m['venue'] || $m['host'])
                        <p class="mt-0.5 text-xs text-(color:--brand-ink)/80">{{ collect([$m['venue'], $m['host'] ? __('Chủ trì: :host', ['host' => $m['host']]) : null])->filter()->implode(' · ') }}</p>
                        @endif
                    </li>
                    @endforeach
                </ol>
            </section>
            @endif

            @if($spotlight['legal_reference'] || $spotlight['directing_agencies'] || $spotlight['source_note'])
            <div class="mt-auto max-w-xl space-y-1 border-t border-(color:--brand-ink)/15 pt-4 text-xs leading-relaxed text-(color:--brand-ink)/85">
                @if($spotlight['legal_reference'])
                <p>
                    <span class="font-semibold">{{ __('Căn cứ:') }}</span>
                    @if($spotlight['legal_url'])
                    <a href="{{ $spotlight['legal_url'] }}" target="_blank" rel="noopener" class="underline underline-offset-2 hover:no-underline">{{ $spotlight['legal_reference'] }}</a>
                    @else
                    {{ $spotlight['legal_reference'] }}
                    @endif
                </p>
                @endif
                @if($spotlight['directing_agencies'])
                <p><span class="font-semibold">{{ __('Cơ quan chỉ đạo:') }}</span> {{ $spotlight['directing_agencies'] }}</p>
                @endif
                @if($spotlight['source_note'])
                <p class="italic [@media(max-height:799px)]:hidden">{{ $spotlight['source_note'] }}</p>
                @endif
            </div>
            @endif
        </div>
    </aside>
    @else
    <aside
        class="relative hidden overflow-hidden bg-linear-to-br from-primary via-blue-700 to-blue-950 text-primary-content lg:flex lg:flex-col lg:items-center lg:justify-center lg:px-12"
        x-data="{ active: 0, total: {{ count($slides) }}, init() { setInterval(() => this.active = (this.active + 1) % this.total, 5000) } }"
    >
        <div class="pointer-events-none absolute -left-24 -top-24 size-80 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -right-20 size-96 rounded-full bg-white/10 blur-3xl"></div>

        <div class="relative flex w-full max-w-2xl flex-col items-center text-center">
            <img
                src="{{ asset('images/post-cover-placeholder.svg') }}"
                alt="{{ __('Minh họa') }}"
                width="640"
                height="480"
                class="mb-10 aspect-4/3 h-auto w-4/5 rounded-box object-contain"
            />

            <div class="grid w-full max-w-md">
                @foreach ($slides as $i => $slide)
                    <div
                        class="col-start-1 row-start-1 opacity-0 transition-opacity duration-500 data-[active=true]:opacity-100"
                        data-active="{{ $i === 0 ? 'true' : 'false' }}"
                        :data-active="active === {{ $i }}"
                        :aria-hidden="active !== {{ $i }}"
                    >
                        <h2 class="text-3xl font-bold leading-tight">{{ $slide['title'] }}</h2>
                        <p class="mt-3 text-base text-primary-content/75">{{ $slide['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="absolute bottom-10 flex gap-2">
            @foreach ($slides as $i => $slide)
                <button
                    type="button"
                    @click="active = {{ $i }}"
                    class="h-2 w-2 rounded-full bg-white/40 transition-all duration-300 hover:bg-white/70 data-[active=true]:w-6 data-[active=true]:bg-white"
                    data-active="{{ $i === 0 ? 'true' : 'false' }}"
                    :data-active="active === {{ $i }}"
                    aria-label="Slide {{ $i + 1 }}"
                ></button>
            @endforeach
        </div>
    </aside>
    @endif

    <main class="flex h-screen flex-col overflow-y-auto bg-base-100 px-4 sm:px-8">
        <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">

            @if($spotlight)
            @php($next = $spotlight['milestones'][0] ?? null)
            <div class="mb-8 rounded-box bg-(color:--brand-surface) p-4 text-(color:--brand-ink) ring-1 ring-(color:--brand-ink)/10 lg:hidden">
                @if($spotlight['logo_url'])
                <img src="{{ $spotlight['logo_url'] }}" alt="{{ $spotlight['name'] }}"
                     width="{{ $spotlight['logo_width'] }}" height="{{ $spotlight['logo_height'] }}"
                     class="h-14 w-auto object-contain object-left">
                @else
                <p class="text-base font-bold leading-snug">{{ $spotlight['name'] }}</p>
                @if($spotlight['theme'])
                <p class="mt-1 text-sm font-semibold italic text-(color:--brand-accent)">“{{ $spotlight['theme'] }}”</p>
                @endif
                @endif
                @if($next)
                <p class="mt-3 border-t border-(color:--brand-ink)/15 pt-3 text-xs">
                    <span class="font-semibold">{{ $next['date'] }}</span> · {{ $next['title'] }}
                    @if($next['tentative'])<span class="text-(color:--brand-ink)/75">({{ __('dự kiến') }})</span>@endif
                </p>
                @endif
            </div>
            @endif

            <div class="mb-8">
                <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }}" width="40" height="40" class="mb-6 h-10 w-auto" />
                <h1 class="text-3xl font-bold text-base-content">@yield('heading')</h1>
                <p class="mt-2 text-sm text-base-content/60">@yield('subheading')</p>
            </div>

            @if (session('status'))
                <div role="alert" class="alert alert-success alert-soft mb-5 text-sm">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="alert alert-error alert-soft mb-5 text-sm">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('form')

        </div>
    </main>
</div>
@endsection

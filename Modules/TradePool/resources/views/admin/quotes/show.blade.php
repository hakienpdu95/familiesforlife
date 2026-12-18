@extends('layouts.backend')
@section('title', $quote->code)

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-base-content">{{ __('Báo giá :code', ['code' => $quote->code]) }}</h1>
        <p class="text-sm text-base-content/60 mt-1">
            {{ $quote->buyerProfile->organization_name }} · {{ __('Hiệu lực đến :date', ['date' => format_date($quote->valid_until)]) }} · {{ $quote->createdBy?->name }}, {{ format_datetime($quote->created_at) }}
        </p>
    </div>
    <a href="{{ route('backend.trade-pool.quotes.pdf', $quote) }}" class="btn btn-primary btn-sm">{{ __('Tải PDF') }}</a>
</div>

@include('tradepool::admin.partials.flash')

<div class="card overflow-hidden tabulator-daisy" x-data="tradePoolLocalTable({{ Js::from(['columns' => 'quoteItems', 'data' => $itemRows, 'pageSize' => 200]) }})"><div x-ref="table"></div></div>
@if($quote->terms)
<div class="card bg-base-100 border border-base-200 mt-4"><div class="card-body text-sm whitespace-pre-line">{{ $quote->terms }}</div></div>
@endif
@endsection

@include('tradepool::admin.partials.assets')

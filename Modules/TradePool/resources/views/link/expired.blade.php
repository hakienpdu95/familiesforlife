@extends('layouts.mobile')
@section('title', __('Link không còn hiệu lực'))

@section('content')
<div class="card bg-base-100 shadow-sm">
    <div class="card-body text-center">
        <p class="text-lg font-semibold">{{ __('Link đã hết hạn hoặc không hợp lệ') }}</p>
        <p class="text-sm text-base-content/70">{{ __('Vui lòng liên hệ đầu mối Trade-Pool để nhận link cập nhật mới.') }}</p>
    </div>
</div>
@endsection

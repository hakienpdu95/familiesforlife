@php($F = \Modules\TradePool\Support\Format::class)
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>{{ $quote->code }}</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: "Open Sans", "DejaVu Sans", Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 0; }
    .watermark { position: fixed; top: 45%; left: 0; width: 100%; text-align: center; transform: rotate(-28deg); font-size: 20px; font-weight: 700; color: rgba(220, 38, 38, 0.09); z-index: 0; white-space: nowrap; }
    .content { position: relative; z-index: 1; }
    header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 14px; }
    h1 { font-size: 20px; margin: 0; color: #0f766e; }
    .muted { color: #6b7280; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #e5e7eb; padding: 6px 7px; vertical-align: top; }
    th { background: #f3f4f6; text-align: left; font-weight: 600; }
    .r { text-align: right; white-space: nowrap; }
    .total td { font-weight: 700; background: #f9fafb; }
    .box { border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 10px; margin-top: 12px; white-space: pre-line; }
    footer { margin-top: 16px; font-size: 9.5px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 6px; }
</style>
</head>
<body>
<div class="watermark">{{ $watermark }}</div>
<div class="content">
    <header>
        <div>
            <h1>{{ __('BẢNG BÁO GIÁ SỈ') }}</h1>
            <div class="muted">{{ config('app.name') }} — Trade-Pool</div>
        </div>
        <div style="text-align:right">
            <div><strong>{{ __('Số:') }}</strong> {{ $quote->code }}</div>
            <div><strong>{{ __('Ngày:') }}</strong> {{ format_date($quote->created_at) }}</div>
            <div><strong>{{ __('Hiệu lực đến:') }}</strong> {{ format_date($quote->valid_until) }}</div>
        </div>
    </header>

    <div><strong>{{ __('Kính gửi:') }}</strong> {{ $buyer->organization_name }}</div>
    <div class="muted">{{ __('Đầu mối báo giá, chứng từ và gom chuyến: :name', ['name' => config('app.name')]) }}</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('Sản phẩm') }}</th>
                <th>{{ __('Cơ sở sản xuất') }}</th>
                <th>{{ __('Quy cách') }}</th>
                <th class="r">{{ __('Số lượng') }}</th>
                <th class="r">{{ __('Đơn giá') }}</th>
                <th class="r">{{ __('Thành tiền') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quote->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <strong>{{ $item['product_name'] }}</strong>
                    @if($item['ocop_star'])<div class="muted">OCOP {{ $item['ocop_star'] }} {{ __('sao') }}</div>@endif
                </td>
                <td>{{ $item['subject_display_name'] }}<div class="muted">{{ $item['province_name'] }}</div></td>
                <td>
                    {{ $item['pack_spec'] }}
                    @if($item['moq'])<div class="muted">MOQ {{ $F::qty($item['moq']) }} {{ $item['unit'] }}</div>@endif
                    @if($item['lead_time_days'])<div class="muted">{{ __('Chuẩn bị :d ngày', ['d' => $item['lead_time_days']]) }}</div>@endif
                </td>
                <td class="r">{{ $F::qty($item['quantity']) }} {{ $item['unit'] }}</td>
                <td class="r">{{ $F::vnd($item['unit_price']) }}@if($showBasis ?? false)<div class="muted">{{ \Modules\TradePool\Enums\PriceBasis::tryFrom($item['price_basis'])?->label() }}</div>@endif</td>
                <td class="r">{{ $F::vnd($item['line_total']) }}</td>
            </tr>
            @endforeach
            <tr class="total">
                <td colspan="6" class="r">{{ __('Tổng cộng') }}</td>
                <td class="r">{{ $F::vnd($quote->total_amount) }}</td>
            </tr>
        </tbody>
    </table>

    @if($quote->terms)
    <div class="box"><strong>{{ __('Điều khoản:') }}</strong>
{{ $quote->terms }}</div>
    @endif

    <footer>
        {{ $watermark }}. {{ __('Tài liệu chứa giá sỉ bảo mật — không chia sẻ cho bên thứ ba.') }}
    </footer>
</div>
</body>
</html>

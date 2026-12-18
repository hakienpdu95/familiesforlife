@php($F = \Modules\TradePool\Support\Format::class)
@php($s = $report['summary'])
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>{{ __('Báo cáo hiệu quả kết nối giao thương') }}</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: "Open Sans", "DejaVu Sans", Arial, sans-serif; font-size: 10.5px; color: #1f2937; margin: 0; }
    header { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 12px; }
    h1 { font-size: 17px; margin: 0; color: #0f766e; text-transform: uppercase; }
    h2 { font-size: 12.5px; margin: 16px 0 6px; color: #0f766e; }
    .muted { color: #6b7280; }
    .meta td { border: 0; padding: 1px 8px 1px 0; }
    table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
    tr { page-break-inside: avoid; }
    th, td { border: 1px solid #e5e7eb; padding: 5px 6px; vertical-align: top; }
    th { background: #f3f4f6; text-align: left; font-weight: 600; }
    .r { text-align: right; white-space: nowrap; }
    .kpis { display: flex; gap: 8px; }
    .kpi { flex: 1; border: 1px solid #e5e7eb; border-radius: 6px; padding: 7px 9px; }
    .kpi b { display: block; font-size: 14px; margin-top: 2px; }
    .ok { color: #15803d; }
    .note { margin-top: 14px; font-size: 9.5px; color: #4b5563; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    .note li { margin-bottom: 2px; }
</style>
</head>
<body>
<header>
    <h1>{{ __('Báo cáo hiệu quả kết nối giao thương B2B') }}</h1>
    <div class="muted">{{ config('app.name') }} — Trade-Pool</div>
    <table class="meta" style="margin-top:6px; width:auto">
        @foreach($labels as $label => $value)<tr><td class="muted">{{ $label }}:</td><td><b>{{ $value }}</b></td></tr>@endforeach
        <tr><td class="muted">{{ __('Ngày lập') }}:</td><td>{{ format_datetime($report['generated_at']) }}</td></tr>
    </table>
</header>

<div class="kpis">
    <div class="kpi">{{ __('Doanh thu xác thực') }}<b class="ok">{{ $F::vnd($s['verified']) }}</b><span class="muted">{{ __(':count đơn hàng', ['count' => $s['orders']]) }}</span></div>
    <div class="kpi">{{ __('Chưa đối soát (không cộng)') }}<b>{{ $F::vnd($s['unreconciled']) }}</b>@if($s['disputed'] > 0)<span class="muted">{{ __('Đang sai lệch: :amount', ['amount' => $F::vnd($s['disputed'])]) }}</span>@endif</div>
    <div class="kpi">{{ __('Tái đặt 30 / ổn định 90 ngày') }}<b>{{ $F::pct($report['repeat'][30]['rate'], 0) }} / {{ $F::pct($report['repeat'][90]['rate'], 0) }}</b><span class="muted">{{ __('Trên :a / :b hạng mục đủ tuổi', ['a' => $report['repeat'][30]['eligible'], 'b' => $report['repeat'][90]['eligible']]) }}</span></div>
    <div class="kpi">{{ __('Quy mô kết nối') }}<b>{{ $s['suppliers'] }} / {{ $s['buyers'] }}</b><span class="muted">{{ __('cơ sở / bên mua, :deals thương vụ', ['deals' => $s['deals']]) }}</span></div>
</div>

<h2>1. {{ __('Phễu chuyển đổi') }}</h2>
<table>
    <tr><th>{{ __('Giai đoạn') }}</th><th class="r">{{ __('Số hạng mục đạt') }}</th><th class="r">{{ __('% trên tổng') }}</th><th class="r">{{ __('% trên số đã gửi mẫu') }}</th></tr>
    @foreach($report['funnel']['rows'] as $row)
    <tr><td>{{ $row['label'] }}</td><td class="r">{{ $row['reached'] }}</td><td class="r">{{ $F::pct($row['of_total']) }}</td><td class="r">{{ $F::pct($row['of_sample']) }}</td></tr>
    @endforeach
</table>

<h2>2. {{ __('Doanh thu theo tháng') }}</h2>
<table>
    <tr><th>{{ __('Tháng') }}</th><th class="r">{{ __('Doanh thu xác thực') }}</th><th class="r">{{ __('Chưa đối soát') }}</th></tr>
    @foreach($report['monthly'] as $row)
    <tr><td>{{ $row['month'] }}</td><td class="r">{{ $F::vnd($row['verified']) }}</td><td class="r muted">{{ $F::vnd($row['unreconciled']) }}</td></tr>
    @endforeach
</table>

<h2>3. {{ __('Theo cơ sở cung ứng') }}</h2>
<table>
    <tr><th>{{ __('Cơ sở') }}</th><th class="r">{{ __('Uy tín') }}</th><th class="r">{{ __('Hạng mục') }}</th><th class="r">{{ __('Đơn thử') }}</th><th class="r">{{ __('Tái đặt 30') }}</th><th class="r">{{ __('Ổn định 90') }}</th><th class="r">{{ __('Doanh thu xác thực') }}</th><th class="r">{{ __('Chưa đối soát') }}</th></tr>
    @forelse($report['suppliers'] as $row)
    <tr><td>{{ $row['name'] }}<br><span class="muted">{{ $row['province'] }}@if($row['star']) · {{ $row['star'] }}★ @endif</span></td><td class="r">{{ $row['reliability'] === null ? '—' : number_format($row['reliability'], 1, ',', '.') }}</td><td class="r">{{ $row['items'] }}</td><td class="r">{{ $row['trial'] }}</td><td class="r">{{ $row['repeat30'] }}</td><td class="r">{{ $row['stable90'] }}</td><td class="r">{{ $F::vnd($row['verified']) }}</td><td class="r muted">{{ $F::vnd($row['unreconciled']) }}</td></tr>
    @empty
    <tr><td colspan="8" class="muted">{{ __('Chưa có số liệu trong kỳ.') }}</td></tr>
    @endforelse
</table>

<h2>4. {{ __('Theo sự kiện xúc tiến') }}</h2>
<table>
    <tr><th>{{ __('Sự kiện xúc tiến') }}</th><th class="r">{{ __('Thương vụ') }}</th><th class="r">{{ __('Hạng mục') }}</th><th class="r">{{ __('Đơn thử') }}</th><th class="r">{{ __('Tái đặt 30') }}</th><th class="r">{{ __('Ổn định 90') }}</th><th class="r">{{ __('Doanh thu xác thực') }}</th><th class="r">{{ __('Chưa đối soát') }}</th></tr>
    @forelse($report['campaigns'] as $row)
    <tr><td>{{ $row['title'] }}@if($row['starts_on'])<br><span class="muted">{{ $row['starts_on'] }}</span>@endif</td><td class="r">{{ $row['deals'] }}</td><td class="r">{{ $row['items'] }}</td><td class="r">{{ $row['trial'] }}</td><td class="r">{{ $row['repeat30'] }}</td><td class="r">{{ $row['stable90'] }}</td><td class="r">{{ $F::vnd($row['verified']) }}</td><td class="r muted">{{ $F::vnd($row['unreconciled']) }}</td></tr>
    @empty
    <tr><td colspan="8" class="muted">{{ __('Chưa có thương vụ nào gắn sự kiện xúc tiến.') }}</td></tr>
    @endforelse
</table>

<h2>5. {{ __('Theo nhóm kênh bên mua') }}</h2>
<table>
    <tr><th>{{ __('Nhóm kênh') }}</th><th class="r">{{ __('Số bên mua') }}</th><th class="r">{{ __('Hạng mục') }}</th><th class="r">{{ __('Đơn thử') }}</th><th class="r">{{ __('Doanh thu xác thực') }}</th><th class="r">{{ __('Chưa đối soát') }}</th></tr>
    @forelse($report['buyerGroups'] as $row)
    <tr><td>{{ $row['label'] }}</td><td class="r">{{ $row['buyers'] }}</td><td class="r">{{ (int) $row['items'] }}</td><td class="r">{{ (int) $row['trial'] }}</td><td class="r">{{ $F::vnd($row['verified']) }}</td><td class="r muted">{{ $F::vnd($row['unreconciled']) }}</td></tr>
    @empty
    <tr><td colspan="6" class="muted">{{ __('Chưa có số liệu trong kỳ.') }}</td></tr>
    @endforelse
</table>

<div class="note">
    <b>{{ __('Ghi chú phương pháp') }}</b>
    <ul>
        <li>{{ __('Doanh thu xác thực: tổng tiền đã thanh toán của các đơn đã giao, được bên mua xác nhận qua link riêng. Số do nền tảng tự ghi nhưng chưa được bên mua xác nhận nằm ở cột "Chưa đối soát" và không cộng vào doanh thu xác thực. Biên bản ghi nhớ (MOU) không được tính là doanh số.') }}</li>
        <li>{{ __('Tái đặt 30/90 ngày: tỷ lệ hạng mục có đơn lặp lại sau đơn thử, chỉ tính hạng mục đã đủ 30/90 ngày kể từ đơn thử.') }}</li>
        <li>{{ __('Bên mua được ẩn danh theo nhóm kênh (loại, quy mô, tỉnh). Nhóm có dưới :min bên mua được gộp lên cấp cao hơn. Không công bố đơn giá hay thông tin liên hệ của bên mua.', ['min' => config('tradepool.report.min_group_size')]) }}</li>
        <li>{{ __('Điểm uy tín (0–5) tổng hợp đánh giá chất lượng của bên mua trong 180 ngày, trừ điểm theo tỷ lệ hàng bị trả và số lần dừng hợp tác vì chất lượng.') }}</li>
    </ul>
</div>
</body>
</html>

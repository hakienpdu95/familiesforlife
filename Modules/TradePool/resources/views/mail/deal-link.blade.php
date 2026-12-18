<!DOCTYPE html>
<html lang="vi">
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <p>{{ __('Kính gửi :name,', ['name' => $recipientName]) }}</p>
    @if($isFollowup)
    <p>{{ __('Platform muốn hỏi nhanh tình hình tái đặt hàng :product trong thương vụ :code. Chỉ mất chưa tới 1 phút, không cần đăng nhập.', ['product' => $productName, 'code' => $dealCode]) }}</p>
    @else
    <p>{{ __('Vui lòng xác nhận số lượng giao nhận và thanh toán của :product trong thương vụ :code. Không cần đăng nhập.', ['product' => $productName, 'code' => $dealCode]) }}</p>
    @endif
    <p style="margin: 24px 0;">
        <a href="{{ $url }}" style="background:#0f766e;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">{{ $isFollowup ? __('Trả lời') : __('Xác nhận') }}</a>
    </p>
    <p style="font-size: 13px; color: #6b7280;">{{ __('Link hiệu lực đến :time. Vui lòng không chuyển tiếp link cho người khác.', ['time' => format_datetime($expiresAt)]) }}</p>
</body>
</html>

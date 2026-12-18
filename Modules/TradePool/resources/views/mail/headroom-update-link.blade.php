<!DOCTYPE html>
<html lang="vi">
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <p>{{ __('Kính gửi :name,', ['name' => $contactName]) }}</p>
    <p>{{ __('Đã đến kỳ cập nhật lượng hàng sẵn sàng giao sỉ của :subject. Bấm nút dưới đây, chọn tình trạng từng sản phẩm và nhập số lượng — không cần đăng nhập.', ['subject' => $subjectName]) }}</p>
    <p style="margin: 24px 0;">
        <a href="{{ $url }}" style="background:#0f766e;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">{{ __('Cập nhật ngay') }}</a>
    </p>
    <p style="font-size: 13px; color: #6b7280;">{{ __('Link hiệu lực đến :time. Vui lòng không chuyển tiếp link cho người khác.', ['time' => format_datetime($expiresAt)]) }}</p>
</body>
</html>

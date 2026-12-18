<?php

namespace Modules\TradePool\Features\Reports\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Features\Reports\Data\ReportFilters;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportTradeReportAction
{
    use AsAction;

    public function handle(array $report, ReportFilters $filters): StreamedResponse
    {
        LogReportExportAction::make()->handle($report, $filters, 'xlsx');

        $s = $report['summary'];
        $pct = fn (?float $v) => $v === null ? '' : round($v * 100, 1);

        $overview = [
            [__('Chỉ số') => __('Kỳ báo cáo'), __('Giá trị') => format_date($filters->from).' – '.format_date($filters->to)],
            [__('Chỉ số') => __('Doanh thu xác thực (đ)'), __('Giá trị') => $s['verified']],
            [__('Chỉ số') => __('Doanh thu chưa đối soát (đ) — không cộng vào doanh thu xác thực'), __('Giá trị') => $s['unreconciled']],
            [__('Chỉ số') => __('Doanh thu đang có sai lệch (đ)'), __('Giá trị') => $s['disputed']],
            [__('Chỉ số') => __('Số đơn hàng'), __('Giá trị') => $s['orders']],
            [__('Chỉ số') => __('Số thỏa thuận'), __('Giá trị') => $s['agreements']],
            [__('Chỉ số') => __('Thương vụ mở trong kỳ'), __('Giá trị') => $s['deals']],
            [__('Chỉ số') => __('Hạng mục (sản phẩm × cơ sở)'), __('Giá trị') => $s['items']],
            [__('Chỉ số') => __('Cơ sở tham gia'), __('Giá trị') => $s['suppliers']],
            [__('Chỉ số') => __('Bên mua tham gia'), __('Giá trị') => $s['buyers']],
            [__('Chỉ số') => __('Tỷ lệ tái đặt 30 ngày (%)'), __('Giá trị') => $pct($report['repeat'][30]['rate'])],
            [__('Chỉ số') => __('Tỷ lệ ổn định 90 ngày (%)'), __('Giá trị') => $pct($report['repeat'][90]['rate'])],
            [__('Chỉ số') => __('Độ tươi dữ liệu dư địa (%)'), __('Giá trị') => $pct($report['freshness']['rate'])],
        ];

        $sheets = new SheetCollection([
            __('Tổng quan') => $overview,
            __('Phễu chuyển đổi') => collect($report['funnel']['rows'])->map(fn ($r) => [
                __('Giai đoạn') => $r['label'],
                __('Số hạng mục đạt') => $r['reached'],
                __('% trên tổng') => $pct($r['of_total']),
                __('% trên số đã gửi mẫu') => $pct($r['of_sample']),
            ])->all() ?: [[__('Giai đoạn') => '']],
            __('Theo tháng') => collect($report['monthly'])->map(fn ($r) => [
                __('Tháng') => $r['month'],
                __('Doanh thu xác thực (đ)') => $r['verified'],
                __('Chưa đối soát (đ)') => $r['unreconciled'],
            ])->all() ?: [[__('Tháng') => '']],
            __('Theo cơ sở') => collect($report['suppliers'])->map(fn ($r) => [
                __('Cơ sở') => $r['name'],
                __('Tỉnh/thành') => $r['province'],
                __('Hạng sao') => $r['star'],
                __('Điểm uy tín') => $r['reliability'],
                __('Hạng mục') => $r['items'],
                __('Đạt đơn thử') => $r['trial'],
                __('Tái đặt 30 ngày') => $r['repeat30'],
                __('Ổn định 90 ngày') => $r['stable90'],
                __('Số bên mua') => $r['buyers'],
                __('Doanh thu xác thực (đ)') => $r['verified'],
                __('Chưa đối soát (đ)') => $r['unreconciled'],
            ])->all() ?: [[__('Cơ sở') => '']],
            __('Theo sự kiện') => collect($report['campaigns'])->map(fn ($r) => [
                __('Sự kiện xúc tiến') => $r['title'],
                __('Ngày') => $r['starts_on'],
                __('Thương vụ') => $r['deals'],
                __('Hạng mục') => $r['items'],
                __('Đạt đơn thử') => $r['trial'],
                __('Tái đặt 30 ngày') => $r['repeat30'],
                __('Ổn định 90 ngày') => $r['stable90'],
                __('Doanh thu xác thực (đ)') => $r['verified'],
                __('Chưa đối soát (đ)') => $r['unreconciled'],
            ])->all() ?: [[__('Sự kiện xúc tiến') => '']],
            __('Theo nhóm bên mua') => collect($report['buyerGroups'])->map(fn ($r) => [
                __('Nhóm kênh') => $r['label'],
                __('Số bên mua') => $r['buyers'],
                __('Hạng mục') => (int) $r['items'],
                __('Đạt đơn thử') => (int) $r['trial'],
                __('Doanh thu xác thực (đ)') => $r['verified'],
                __('Chưa đối soát (đ)') => $r['unreconciled'],
            ])->all() ?: [[__('Nhóm kênh') => '']],
        ]);

        return (new FastExcel($sheets))->download('trade-pool-report_'.$filters->from->format('Ymd').'-'.$filters->to->format('Ymd').'.xlsx');
    }
}

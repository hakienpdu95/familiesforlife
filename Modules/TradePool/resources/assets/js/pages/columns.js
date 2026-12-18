import { EMPTY, badge, esc, link, qty, stars, vnd } from '../shared.js';
import { t } from '../../../../../../resources/js/shared/i18n.js';

const openBtn = (url, label) => (url ? '<a href="' + esc(url) + '" class="btn btn-ghost btn-xs">' + esc(label) + '</a>' : '');

export const COLUMN_SETS = {
    suppliers: [
        {
            title: t('Cơ sở'), field: 'subject_name', responsive: 0, minWidth: 240, sorter: 'string',
            formatter: (c) => { const d = c.getRow().getData(); return link(d.show_url, d.subject_name) + ' ' + stars(d.ocop_star); },
        },
        { title: t('Tỉnh/thành'), field: 'province_name', minWidth: 140, headerSort: false, formatter: (c) => esc(c.getValue()) || EMPTY },
        { title: t('Trạng thái'), field: 'eligibility', width: 140, formatter: (c) => { const d = c.getRow().getData(); return badge(d.eligibility_label, d.eligibility_badge); } },
        { title: t('SKU niêm yết'), field: 'listed_count', width: 120, hozAlign: 'right', sorter: 'number' },
        {
            title: t('Cập nhật dư địa gần nhất'), field: 'last_headroom_at', width: 190,
            formatter: (c) => { const d = c.getRow().getData(); return d.last_headroom_at ? '<span class="' + (d.headroom_stale ? 'text-error' : '') + '">' + esc(d.last_headroom_at) + '</span>' : '<span class="text-base-content/40">' + esc(t('Chưa có')) + '</span>'; },
        },
        { title: '', responsive: 0, field: 'show_url', width: 80, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Mở')) },
    ],

    enrollable: [
        { title: t('Chủ thể'), field: 'name', responsive: 0, minWidth: 240, formatter: (c) => '<span class="font-medium">' + esc(c.getValue()) + '</span>' },
        { title: t('Địa bàn'), field: 'location', minWidth: 180, formatter: (c) => esc(c.getValue()) || EMPTY },
        { title: t('Hạng sao'), field: 'ocop_star', width: 110, hozAlign: 'center', sorter: 'number', formatter: (c) => stars(c.getValue()) || EMPTY },
        { title: t('Sản phẩm'), field: 'products_count', width: 110, hozAlign: 'right', sorter: 'number' },
        {
            title: '', responsive: 0, field: 'id', width: 140, hozAlign: 'right', headerSort: false,
            formatter: (c) => '<button type="button" class="btn btn-primary btn-xs" data-enroll="' + esc(c.getValue()) + '">' + esc(t('Thêm vào Pool')) + '</button>',
            cellClick: (e, c) => { if (e.target.closest('[data-enroll]')) window.tradePoolEnroll?.(c.getValue()); },
        },
    ],

    headroom: [
        { title: t('Sản phẩm'), field: 'product_name', responsive: 0, minWidth: 200, headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return link(d.edit_url, d.product_name) + (d.is_listed ? '' : ' <span class="badge badge-ghost badge-xs">' + esc(t('Chưa niêm yết')) + '</span>'); } },
        { title: t('Cơ sở'), field: 'ocop_subject_id', minWidth: 160, formatter: (c) => { const d = c.getRow().getData(); return esc(d.subject_name) + '<span class="block text-xs text-base-content/50">' + esc(d.province_name ?? '') + '</span>'; } },
        { title: t('Tình trạng'), field: 'state_label', width: 120, headerSort: false, responsive: 0, formatter: (c) => { const d = c.getRow().getData(); return badge(d.state_label, d.state_badge); } },
        { title: t('Khả dụng'), field: 'available_qty', width: 110, hozAlign: 'right', headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return d.available_qty == null ? EMPTY : qty(d.available_qty) + ' ' + esc(d.unit); } },
        { title: t('Công suất/tháng'), field: 'monthly_capacity', width: 120, responsive: 3, hozAlign: 'right', formatter: (c) => qty(c.getValue()) },
        { title: t('Mùa vụ'), field: 'season_months', width: 110, responsive: 3, headerSort: false, formatter: (c) => { const m = c.getValue() || []; return m.length ? '<span class="text-xs">' + m.map((x) => 'T' + x).join(', ') + '</span>' : '<span class="text-xs">' + esc(t('Quanh năm')) + '</span>'; } },
        { title: t('Giá sỉ từ'), field: 'min_price', width: 110, hozAlign: 'right', headerSort: false, responsive: 2, formatter: (c) => vnd(c.getValue()) },
        { title: t('Cập nhật'), field: 'updated_at', width: 170, responsive: 2, formatter: (c) => { const d = c.getRow().getData(); return d.updated_at ? '<span class="text-xs">' + esc(d.updated_at) + '</span> ' + badge(d.quality_label, d.quality_badge, 'badge-xs') : EMPTY; } },
    ],

    buyers: [
        { title: t('Đơn vị'), field: 'organization_name', responsive: 0, minWidth: 220, formatter: (c) => { const d = c.getRow().getData(); return link(d.edit_url, d.organization_name) + (d.outlet_count ? '<span class="block text-xs text-base-content/50">' + esc(t(':n điểm bán').replace(':n', d.outlet_count)) + '</span>' : ''); } },
        { title: t('Loại'), field: 'buyer_type', minWidth: 170, formatter: (c) => '<span class="text-xs">' + esc(c.getValue()) + '</span>' },
        { title: t('Liên hệ'), field: 'contact_name', minWidth: 160, headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return '<span class="text-xs">' + esc(d.contact_name) + '<span class="block text-base-content/60">' + esc(d.phone) + '</span></span>'; } },
        { title: t('Trạng thái'), field: 'status', width: 140, formatter: (c) => { const d = c.getRow().getData(); return badge(d.status_label, d.status_badge); } },
        { title: t('Nêu tên trong báo cáo'), field: 'allow_public_reference', width: 170, headerSort: false, formatter: (c) => (c.getValue() ? badge(t('Đồng ý'), 'badge-success', 'badge-xs') : '<span class="badge badge-xs badge-ghost">' + esc(t('Ẩn danh')) + '</span>') },
        { title: t('Báo giá'), field: 'quotes_count', width: 100, hozAlign: 'right', sorter: 'number' },
        { title: '', responsive: 0, field: 'edit_url', width: 80, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Mở')) },
    ],

    quotes: [
        { title: t('Mã'), field: 'code', responsive: 0, width: 150, formatter: (c) => { const d = c.getRow().getData(); return link(d.show_url, d.code, 'link link-hover font-mono font-medium'); } },
        { title: t('Bên mua'), field: 'buyer_name', minWidth: 200, headerSort: false, formatter: (c) => esc(c.getValue()) },
        { title: t('Số dòng'), field: 'items_count', width: 100, hozAlign: 'right', headerSort: false },
        { title: t('Tổng tiền'), field: 'total_amount', width: 150, hozAlign: 'right', formatter: (c) => vnd(c.getValue()) },
        { title: t('Hiệu lực đến'), field: 'valid_until', width: 130, formatter: (c) => { const d = c.getRow().getData(); return '<span class="' + (d.expired ? 'text-base-content/40' : '') + '">' + esc(d.valid_until) + '</span>'; } },
        { title: t('Người tạo'), field: 'created_at', minWidth: 170, formatter: (c) => { const d = c.getRow().getData(); return '<span class="text-xs">' + esc(d.created_by ?? '') + '<span class="block text-base-content/50">' + esc(d.created_at) + '</span></span>'; } },
        { title: '', responsive: 0, field: 'pdf_url', width: 80, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), 'PDF') },
    ],

    deals: [
        { title: t('Mã'), field: 'code', responsive: 0, width: 140, formatter: (c) => { const d = c.getRow().getData(); return link(d.show_url, d.code, 'link link-hover font-mono font-medium'); } },
        { title: t('Bên mua'), field: 'buyer_name', responsive: 0, minWidth: 200, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.buyer_name) + '</span><span class="block text-xs text-base-content/50">' + esc(d.buyer_type ?? '') + '</span>'; } },
        { title: t('Giai đoạn'), field: 'status', width: 150, responsive: 0, formatter: (c) => { const d = c.getRow().getData(); return badge(d.status_label, d.status_badge) + (d.attention_count > 0 ? ' ' + badge(t('Cần gọi'), 'badge-error', 'badge-xs') : ''); } },
        { title: t('Hạng mục'), field: 'active_items_count', width: 110, hozAlign: 'right', formatter: (c) => { const d = c.getRow().getData(); return esc(d.active_items_count) + (d.items_count > d.active_items_count ? '<span class="text-base-content/40 text-xs"> / ' + esc(d.items_count) + '</span>' : ''); } },
        { title: t('Phụ trách'), field: 'owner', minWidth: 140, headerSort: false, responsive: 2, formatter: (c) => esc(c.getValue()) || EMPTY },
        { title: t('Cập nhật'), field: 'updated_at', width: 160, responsive: 2 },
        { title: '', responsive: 0, field: 'show_url', width: 80, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Mở')) },
    ],

    followups: [
        { title: t('Thương vụ'), field: 'deal_code', responsive: 0, width: 130, headerSort: false, formatter: (c) => '<span class="font-mono text-xs">' + esc(c.getValue()) + '</span>' },
        { title: t('Sản phẩm / bên mua'), field: 'product_name', responsive: 0, minWidth: 220, headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.product_name) + '</span><span class="block text-xs text-base-content/60">' + esc(d.buyer_name) + (d.buyer_contact ? ' · ' + esc(d.buyer_contact) : '') + '</span>'; } },
        { title: t('Mốc'), field: 'checkpoint', width: 130, formatter: (c) => { const d = c.getRow().getData(); return badge(d.checkpoint_label, d.checkpoint === 'day_90' ? 'badge-primary' : 'badge-info'); } },
        { title: t('Đến hạn'), field: 'due_on', width: 120 },
        { title: t('Trạng thái'), field: 'status', width: 130, responsive: 0, formatter: (c) => { const d = c.getRow().getData(); return badge(d.status_label, d.status_badge); } },
        { title: t('Kết quả'), field: 'answered_at', minWidth: 170, responsive: 2, formatter: (c) => { const d = c.getRow().getData(); return d.answer ? '<span class="text-xs whitespace-normal">' + esc(d.answer) + '</span>' : (d.sent_at ? '<span class="text-xs text-base-content/50">' + esc(t('Gửi lúc :time').replace(':time', d.sent_at)) + '</span>' : EMPTY); } },
        { title: '', responsive: 0, field: 'item_url', width: 90, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Xử lý')) },
    ],

    alerts: [
        { title: t('Mức'), field: 'severity', width: 175, responsive: 0, formatter: (c) => { const d = c.getRow().getData(); return badge(d.severity_label, d.severity_badge) + '<span class="block mt-1">' + badge(d.type_label, d.type_badge, 'badge-xs badge-outline') + '</span>'; } },
        {
            title: t('Cảnh báo'), field: 'title', responsive: 0, minWidth: 320, headerSort: false,
            formatter: (c) => {
                const d = c.getRow().getData();
                let html = '<span class="font-medium whitespace-normal ' + (d.state === 'resolved' ? 'text-base-content/50 line-through' : '') + '">' + esc(d.title) + '</span><span class="block text-xs text-base-content/60 whitespace-normal">' + esc(d.body) + '</span>';
                if (d.backups.length) {
                    html += '<span class="block text-xs mt-1 whitespace-normal"><span class="font-semibold">' + esc(t('Gợi ý dự phòng')) + ':</span> ' + d.backups.map((b) => '<a class="link link-primary" href="' + esc(b.url) + '">' + esc(b.label) + '</a>' + (b.score ? ' (' + esc(b.score) + '★)' : '')).join(' · ') + '</span>';
                } else if (d.type === 'supply_risk') {
                    html += '<span class="block text-xs mt-1 text-warning">' + esc(d.no_category ? t('Sản phẩm chưa gắn danh mục OCOP nên chưa gợi ý được cơ sở dự phòng') : t('Chưa có cơ sở dự phòng cùng danh mục còn dư địa')) + '</span>';
                }
                return html;
            },
        },
        { title: t('Phát hiện'), field: 'first_detected_at', width: 150, responsive: 2, formatter: (c) => { const d = c.getRow().getData(); return '<span class="text-xs">' + esc(d.first_detected_at) + '</span>' + (d.state_note ? '<span class="block text-xs text-base-content/50 whitespace-normal">' + esc(d.state_note) + '</span>' : ''); } },
        {
            title: '', field: 'url', width: 170, responsive: 0, hozAlign: 'right', headerSort: false,
            formatter: (c) => { const d = c.getRow().getData(); return (d.ack_url ? '<button type="button" class="btn btn-outline btn-xs" data-ack>' + esc(t('Đã nhận')) + '</button> ' : '') + openBtn(d.url, t('Xử lý')); },
            cellClick: async (e, c) => {
                const btn = e.target.closest('[data-ack]');
                if (!btn) return;
                btn.disabled = true;
                const res = await fetch(c.getRow().getData().ack_url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } });
                if (res.ok) c.getTable().setData(); else btn.disabled = false;
            },
        },
    ],
};

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content ?? '';

export const LOCAL_COLUMN_SETS = {
    dealItems: [
        { title: t('Sản phẩm / cơ sở'), field: 'product_name', minWidth: 220, formatter: (c) => { const d = c.getRow().getData(); return link(d.show_url, d.product_name) + '<span class="block text-xs text-base-content/60">' + esc(d.subject_name) + (d.province_name ? ' · ' + esc(d.province_name) : '') + '</span>'; } },
        { title: t('Giai đoạn'), field: 'stage_label', width: 150, formatter: (c) => { const d = c.getRow().getData(); return badge(d.stage_label, d.stage_badge) + (d.closed_note ? '<span class="block text-xs text-base-content/50 mt-1">' + esc(d.closed_note) + '</span>' : ''); } },
        { title: t('Đơn giá chốt'), field: 'agreed_unit_price', width: 130, hozAlign: 'right', sorter: 'number', formatter: (c) => { const d = c.getRow().getData(); return d.agreed_unit_price == null ? EMPTY : vnd(d.agreed_unit_price) + '<span class="block text-xs text-base-content/50">/' + esc(d.unit) + '</span>'; } },
        { title: t('Phí'), field: 'fee_rate', width: 80, hozAlign: 'right', sorter: 'number', formatter: (c) => { const d = c.getRow().getData(); return '<span class="' + (d.fee_overridden ? 'font-semibold' : 'text-base-content/60') + '">' + esc(d.fee_rate) + '%</span>'; } },
        { title: t('Đơn hàng'), field: 'orders_count', width: 140, hozAlign: 'right', sorter: 'number', formatter: (c) => { const d = c.getRow().getData(); return d.orders_count ? esc(d.orders_count) + '<span class="block text-xs text-base-content/50">' + vnd(d.ordered_total) + '</span>' : EMPTY; } },
        { title: t('Đơn thử'), field: 'first_trial_order_on', width: 110, formatter: (c) => esc(c.getValue()) || EMPTY },
        { title: t('Theo dõi kế tiếp'), field: 'next_followup', width: 150, headerSort: false, formatter: (c) => { const f = c.getValue(); return f ? '<span class="text-xs ' + (f.overdue ? 'text-error font-semibold' : '') + '">' + esc(f.label) + '<span class="block">' + esc(f.due_on) + '</span></span>' : EMPTY; } },
        { title: '', field: 'show_url', width: 80, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Mở')) },
    ],

    reportSuppliers: [
        { title: t('Cơ sở'), field: 'name', minWidth: 220, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.name) + '</span> ' + stars(d.star) + '<span class="block text-xs text-base-content/60">' + esc(d.province) + '</span>'; } },
        { title: t('Uy tín'), field: 'reliability', width: 100, hozAlign: 'right', sorter: 'number', formatter: (c) => (c.getValue() == null ? EMPTY : Number(c.getValue()).toFixed(1)) },
        { title: t('Hạng mục'), field: 'items', width: 120, hozAlign: 'right', sorter: 'number' },
        { title: t('Đơn thử / 30 / 90 ngày'), field: 'trial', width: 190, hozAlign: 'right', sorter: 'number', formatter: (c) => { const d = c.getRow().getData(); return esc(d.trial) + ' / ' + esc(d.repeat30) + ' / ' + esc(d.stable90); } },
        { title: t('Bên mua'), field: 'buyers', width: 115, hozAlign: 'right', sorter: 'number' },
        { title: t('Doanh thu xác thực'), field: 'verified', width: 200, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="font-semibold text-success">' + vnd(c.getValue()) + '</span>' },
        { title: t('Chưa đối soát'), field: 'unreconciled', width: 165, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="text-base-content/60">' + vnd(c.getValue()) + '</span>' },
        { title: t('Phí thành công'), field: 'fee', width: 170, hozAlign: 'right', sorter: 'number', formatter: (c) => vnd(c.getValue()) },
    ],

    reportCampaigns: [
        { title: t('Sự kiện xúc tiến'), field: 'title', minWidth: 220, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium whitespace-normal">' + esc(d.title) + '</span>' + (d.starts_on ? '<span class="block text-xs text-base-content/60">' + esc(d.starts_on) + '</span>' : ''); } },
        { title: t('Thương vụ'), field: 'deals', width: 125, hozAlign: 'right', sorter: 'number' },
        { title: t('Hạng mục'), field: 'items', width: 120, hozAlign: 'right', sorter: 'number' },
        { title: t('Đơn thử / 30 / 90 ngày'), field: 'trial', width: 190, hozAlign: 'right', sorter: 'number', formatter: (c) => { const d = c.getRow().getData(); return esc(d.trial) + ' / ' + esc(d.repeat30) + ' / ' + esc(d.stable90); } },
        { title: t('Doanh thu xác thực'), field: 'verified', width: 200, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="font-semibold text-success">' + vnd(c.getValue()) + '</span>' },
        { title: t('Chưa đối soát'), field: 'unreconciled', width: 165, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="text-base-content/60">' + vnd(c.getValue()) + '</span>' },
    ],

    reportBuyers: [
        { title: t('Nhóm kênh'), field: 'label', minWidth: 260, formatter: (c) => { const d = c.getRow().getData(); return '<span class="whitespace-normal">' + esc(d.label) + '</span>' + (d.public ? ' ' + badge(t('Đồng ý công khai'), 'badge-info', 'badge-xs') : ''); } },
        { title: t('Số bên mua'), field: 'buyers', width: 135, hozAlign: 'right', sorter: 'number' },
        { title: t('Hạng mục'), field: 'items', width: 120, hozAlign: 'right', sorter: 'number' },
        { title: t('Đạt đơn thử'), field: 'trial', width: 140, hozAlign: 'right', sorter: 'number' },
        { title: t('Doanh thu xác thực'), field: 'verified', width: 200, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="font-semibold text-success">' + vnd(c.getValue()) + '</span>' },
        { title: t('Chưa đối soát'), field: 'unreconciled', width: 165, hozAlign: 'right', sorter: 'number', formatter: (c) => '<span class="text-base-content/60">' + vnd(c.getValue()) + '</span>' },
    ],

    disputes: [
        { title: t('Thương vụ'), field: 'deal_code', width: 130, formatter: (c) => '<span class="font-mono text-xs">' + esc(c.getValue()) + '</span>' },
        { title: t('Sản phẩm'), field: 'product_name', minWidth: 180, formatter: (c) => '<span class="font-medium">' + esc(c.getValue()) + '</span>' },
        { title: t('Mốc'), field: 'type_label', width: 150, formatter: (c) => { const d = c.getRow().getData(); return esc(d.type_label) + '<span class="block text-xs text-base-content/50">' + esc(d.occurred_on) + '</span>'; } },
        { title: t('Bên báo sai lệch'), field: 'parties', width: 150, formatter: (c) => badge(c.getValue(), 'badge-error', 'badge-xs') },
        { title: t('Nội dung'), field: 'comment', minWidth: 200, formatter: (c) => '<span class="text-xs whitespace-normal">' + esc(c.getValue()) + '</span>' },
        { title: '', field: 'url', width: 90, hozAlign: 'right', headerSort: false, formatter: (c) => openBtn(c.getValue(), t('Xử lý')) },
    ],

    supplierProducts: [
        { title: t('Sản phẩm'), field: 'name', minWidth: 200, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.name) + '</span> ' + stars(d.star_rating); } },
        { title: t('Niêm yết'), field: 'is_listed', width: 110, formatter: (c) => { const d = c.getRow().getData(); if (!d.declared) return '<span class="text-base-content/40 text-xs">' + esc(t('Chưa khai báo')) + '</span>'; return d.is_listed ? badge(t('Có'), 'badge-success', 'badge-xs') : '<span class="badge badge-xs badge-ghost">' + esc(t('Không')) + '</span>'; } },
        { title: t('Dư địa'), field: 'state_label', width: 140, formatter: (c) => { const d = c.getRow().getData(); return badge(d.state_label, d.state_badge); } },
        { title: t('Khả dụng'), field: 'available_qty', width: 120, hozAlign: 'right', formatter: (c) => { const d = c.getRow().getData(); return d.available_qty == null ? EMPTY : qty(d.available_qty) + ' ' + esc(d.unit); } },
        { title: t('Giá sỉ từ'), field: 'min_price', width: 120, hozAlign: 'right', formatter: (c) => vnd(c.getValue()) },
        { title: '', field: 'edit_url', width: 90, hozAlign: 'right', headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return openBtn(d.edit_url, d.declared ? t('Sửa') : t('Khai báo')); } },
    ],

    recognitions: [
        { title: t('Loại / cấp'), field: 'kind_label', minWidth: 170, formatter: (c) => { const d = c.getRow().getData(); return badge(d.kind_label, d.kind_badge) + '<span class="text-xs text-base-content/60 block mt-1">' + esc(d.level_label) + ' · ' + esc(d.recognition_year) + '</span>'; } },
        { title: t('Quyết định'), field: 'decision_no', minWidth: 200, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.decision_no) + '</span><span class="text-xs text-base-content/60 block whitespace-normal">' + esc(d.decision_date) + ' — ' + esc(d.issuer) + '</span>'; } },
        { title: t('Phạm vi'), field: 'scope', minWidth: 140, formatter: (c) => esc(c.getValue()) },
        { title: t('Hiệu lực'), field: 'valid_until', width: 130, formatter: (c) => { const d = c.getRow().getData(); return d.valid_until ? '<span class="' + (d.in_force ? '' : 'text-error') + '">' + esc(d.valid_until) + '</span>' : '<span class="text-base-content/50 text-xs">' + esc(t('Không ghi thời hạn')) + '</span>'; } },
        { title: t('File'), field: 'files', minWidth: 160, headerSort: false, formatter: (c) => (c.getValue() || []).map((f) => '<a href="' + esc(f.url) + '" target="_blank" rel="noopener" class="link link-hover text-xs block truncate">' + esc(f.name) + '</a>').join('') || EMPTY },
        {
            title: '', field: 'destroy_url', width: 70, hozAlign: 'right', headerSort: false,
            formatter: (c) => '<form method="POST" action="' + esc(c.getValue()) + '" onsubmit="return confirm(' + esc(JSON.stringify(t('Xoá công nhận này?'))) + ')">'
                + '<input type="hidden" name="_token" value="' + esc(csrf()) + '"><input type="hidden" name="_method" value="DELETE">'
                + '<button class="btn btn-ghost btn-xs text-error">' + esc(t('Xoá')) + '</button></form>',
        },
    ],

    headroomHistory: [
        { title: t('Thời điểm'), field: 'created_at', width: 160 },
        { title: t('Tình trạng'), field: 'availability_label', width: 120, formatter: (c) => { const d = c.getRow().getData(); return badge(d.availability_label, d.availability_badge); } },
        { title: t('Khả dụng'), field: 'available_qty', width: 110, hozAlign: 'right', sorter: 'number', formatter: (c) => qty(c.getValue()) },
        { title: t('Đã cam kết'), field: 'committed_qty', width: 110, hozAlign: 'right', sorter: 'number', formatter: (c) => qty(c.getValue()) },
        { title: t('Đủ đến'), field: 'valid_until', width: 110, formatter: (c) => esc(c.getValue()) || EMPTY },
        { title: t('Nguồn'), field: 'source_label', minWidth: 170, formatter: (c) => { const d = c.getRow().getData(); return esc(d.source_label) + ' ' + badge(d.quality_label, d.quality_badge, 'badge-xs') + (d.recorded_by ? '<span class="block text-xs text-base-content/50">' + esc(d.recorded_by) + '</span>' : ''); } },
        { title: t('Ghi chú'), field: 'note', minWidth: 160, formatter: (c) => '<span class="text-xs whitespace-normal">' + esc(c.getValue()) + '</span>' },
    ],

    quoteItems: [
        { title: '#', formatter: 'rownum', width: 50, headerSort: false },
        { title: t('Sản phẩm'), field: 'product_name', minWidth: 180, formatter: (c) => '<span class="font-medium">' + esc(c.getValue()) + '</span>' },
        { title: t('Cơ sở'), field: 'subject_display_name', minWidth: 170, formatter: (c) => { const d = c.getRow().getData(); return '<span class="text-xs">' + esc(d.subject_display_name) + '<span class="block text-base-content/50">' + esc(d.province_name ?? '') + '</span></span>'; } },
        { title: t('Quy cách'), field: 'pack_spec', minWidth: 120, formatter: (c) => '<span class="text-xs">' + esc(c.getValue()) + '</span>' },
        { title: t('Số lượng'), field: 'quantity', width: 120, hozAlign: 'right', formatter: (c) => qty(c.getValue()) + ' ' + esc(c.getRow().getData().unit) },
        { title: t('Đơn giá'), field: 'unit_price', width: 140, hozAlign: 'right', formatter: (c) => vnd(c.getValue()) + '<span class="block text-xs text-base-content/50">' + esc(c.getRow().getData().price_basis_label ?? '') + '</span>' },
        { title: t('Thành tiền'), field: 'line_total', width: 150, hozAlign: 'right', bottomCalc: 'sum', bottomCalcFormatter: (c) => '<strong>' + vnd(c.getValue()) + '</strong>', formatter: (c) => '<span class="font-medium">' + vnd(c.getValue()) + '</span>' },
    ],
};

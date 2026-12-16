/**
 * pages/event-index.js
 * Alpine component + Tabulator cho dashboard/events — cùng pattern article-index.js.
 * Duyệt/Xuất bản/Lưu trữ gọi AJAX trực tiếp; Từ chối cần thu lý do nên dùng 1 modal dùng
 * chung cho mọi hàng (đổi action qua JS thay vì Alpine per-row) — cùng cách tag-index.js xử
 * lý modal "Gộp tag".
 *
 * Server data truyền vào qua x-data="eventListPage({{ Js::from([...]) }})".
 */

import { createTs } from '@shared/tom-select-factory.js';

import { t } from '../../../../../../resources/js/shared/i18n.js';
function esc(v) {
    if (v == null) return '';
    return String(v)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function csrf() {
    return document.querySelector('meta[name=csrf-token]')?.content ?? '';
}

const COLUMNS = [
    {
        title: t('Sự kiện'), field: 'title', minWidth: 240, sorter: 'string',
        formatter(cell) {
            const d = cell.getRow().getData();
            let html = '<div class="py-1 whitespace-normal"><a href="' + esc(d.edit_url) + '" class="font-medium text-sm leading-snug hover:text-primary">' + esc(d.title) + '</a>';
            if (d.campaign_label) {
                html += '<div class="mt-1 flex flex-wrap items-center gap-1 text-xs">'
                    + '<span class="badge badge-primary badge-soft badge-xs whitespace-nowrap">' + esc(d.campaign_year) + ' · ' + esc(d.campaign_label) + '</span>'
                    + (d.activity_url
                        ? '<a href="' + esc(d.activity_url) + '" class="truncate text-base-content/55 hover:text-primary hover:underline" title="' + esc(d.activity_title) + '">↳ ' + esc(d.activity_org) + '</a>'
                        : '<span class="truncate text-base-content/55">↳ ' + esc(d.activity_org || '') + '</span>')
                    + '</div>';
            } else {
                html += '<div class="text-xs text-base-content/40 font-mono truncate">' + esc(d.slug) + '</div>';
            }
            return html + '</div>';
        },
    },
    {
        title: t('Danh mục'), field: 'category_name', width: 130, headerSort: false,
        formatter(cell) {
            const d = cell.getRow().getData();
            if (!d.category_name) return '<span class="text-base-content/25 text-xs">—</span>';
            return '<span class="text-sm">' + esc(d.category_name) + '</span>';
        },
    },
    {
        title: t('Thời gian'), field: 'start_date', width: 175, sorter: 'string',
        formatter(cell) {
            const d = cell.getRow().getData();
            return '<div class="whitespace-normal"><span class="text-sm tabular-nums">' + esc(d.start_date) + (d.end_date && d.end_date !== d.start_date ? ' – ' + esc(d.end_date) : '') + '</span>'
                + (d.is_running ? '<div><span class="badge badge-success badge-soft badge-xs">' + t('Đang diễn ra') + '</span></div>' : '') + '</div>';
        },
    },
    {
        title: t('Tỉnh/thành'), field: 'province_name', width: 120, responsive: 3, headerSort: false,
        formatter(cell) {
            return cell.getValue() ? '<span class="text-sm" title="' + esc(cell.getValue()) + '">' + esc(String(cell.getValue()).replace(/^(Thành phố|Tỉnh)\s+/u, '')) + '</span>' : '<span class="text-base-content/25 text-xs">—</span>';
        },
    },
    {
        title: t('Trạng thái'), field: 'status_value', width: 130, hozAlign: 'center', sorter: 'string',
        formatter(cell) {
            const d = cell.getRow().getData();
            return '<span class="badge badge-sm ' + esc(d.status_badge) + '">' + esc(d.status_label) + '</span>';
        },
    },
    {
        title: '', field: 'id', width: 270, hozAlign: 'right', headerSort: false, frozen: true, responsive: 0,
        formatter(cell) {
            const d = cell.getRow().getData();
            let html = '<div class="flex items-center justify-end gap-1.5">';

            if (d.can_approve) {
                html += '<button class="btn btn-success btn-xs" data-url="' + esc(d.approve_url) + ('" onclick="window.eventAction(this.dataset.url, \'Đã duyệt sự kiện.\')">' + t('Duyệt') + '</button>');
            }
            if (d.can_reject) {
                html += '<button class="btn btn-error btn-outline btn-xs" data-url="' + esc(d.reject_url) + '" data-title="' + esc(d.title) + ('" onclick="window.eventRejectConfirm(this.dataset.url, this.dataset.title)">' + t('Từ chối') + '</button>');
            }
            if (d.can_publish) {
                html += '<button class="btn btn-primary btn-xs" data-url="' + esc(d.publish_url) + ('" onclick="window.eventAction(this.dataset.url, \'Đã xuất bản sự kiện.\')">' + t('Xuất bản') + '</button>');
            }
            if (d.can_archive) {
                html += '<button class="btn btn-ghost btn-xs" data-url="' + esc(d.archive_url) + '" data-title="' + esc(d.title) + ('" onclick="window.eventArchiveConfirm(this.dataset.url, this.dataset.title)">' + t('Lưu trữ') + '</button>');
            }
            if (d.can_update) {
                html += '<a href="' + esc(d.edit_url) + ('" class="btn btn-ghost btn-xs btn-square" title="' + t('Sửa') + '">')
                    + '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>'
                    + '</a>';
            }

            html += '</div>';
            return html;
        },
    },
];

// ── AJAX action đơn giản (Duyệt/Xuất bản) ─────────────────────────────────────

window.eventAction = async function (url, successMessage) {
    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: '',
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok) {
            window.eventTable?.replaceData();
        } else {
            alert(data.message || t('Thao tác thất bại. Vui lòng thử lại.'));
        }
    } catch (e) {
        console.error('[event] action failed', e);
        alert(t('Lỗi kết nối. Vui lòng thử lại.'));
    }
};

// ── Từ chối (cần lý do) ────────────────────────────────────────────────────────

let pendingRejectUrl = null;

window.eventRejectConfirm = function (url, title) {
    pendingRejectUrl = url;
    const titleEl = document.getElementById('eventRejectTitle');
    if (titleEl) titleEl.textContent = '"' + title + '"';
    const reasonEl = document.getElementById('eventRejectReason');
    if (reasonEl) reasonEl.value = '';
    document.getElementById('eventRejectModal')?.showModal();
};

// ── Lưu trữ (confirm đơn giản, dùng modal chung thay vì window.confirm) ────────

let pendingArchiveUrl = null;

window.eventArchiveConfirm = function (url, title) {
    pendingArchiveUrl = url;
    const titleEl = document.getElementById('eventArchiveTitle');
    if (titleEl) titleEl.textContent = '"' + title + '"';
    document.getElementById('eventArchiveModal')?.showModal();
};

document.addEventListener('DOMContentLoaded', () => {
    const confirmRejectBtn = document.getElementById('eventConfirmRejectBtn');
    if (confirmRejectBtn) {
        confirmRejectBtn.addEventListener('click', async function () {
            if (!pendingRejectUrl) return;
            const reason = document.getElementById('eventRejectReason')?.value?.trim();
            if (!reason) { alert(t('Vui lòng nhập lý do từ chối.')); return; }

            this.disabled = true;
            this.textContent = t('Đang xử lý...');

            try {
                const res = await fetch(pendingRejectUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'rejected_reason=' + encodeURIComponent(reason),
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    document.getElementById('eventRejectModal')?.close();
                    window.eventTable?.replaceData();
                } else {
                    alert(data.message || t('Từ chối thất bại. Vui lòng thử lại.'));
                }
            } catch (e) {
                console.error('[event] reject failed', e);
                alert(t('Lỗi kết nối. Vui lòng thử lại.'));
            } finally {
                this.disabled = false;
                this.textContent = t('Từ chối sự kiện');
                pendingRejectUrl = null;
            }
        });
    }

    const confirmArchiveBtn = document.getElementById('eventConfirmArchiveBtn');
    if (confirmArchiveBtn) {
        confirmArchiveBtn.addEventListener('click', async function () {
            if (!pendingArchiveUrl) return;

            this.disabled = true;
            this.textContent = t('Đang xử lý...');

            try {
                const res = await fetch(pendingArchiveUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: '',
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    document.getElementById('eventArchiveModal')?.close();
                    window.eventTable?.replaceData();
                } else {
                    alert(data.message || t('Lưu trữ thất bại. Vui lòng thử lại.'));
                }
            } catch (e) {
                console.error('[event] archive failed', e);
                alert(t('Lỗi kết nối. Vui lòng thử lại.'));
            } finally {
                this.disabled = false;
                this.textContent = t('Lưu trữ sự kiện');
                pendingArchiveUrl = null;
            }
        });
    }
});

// ── Alpine component ──────────────────────────────────────────────────────────

document.addEventListener('alpine:init', () => {
    Alpine.data('eventListPage', (serverData = {}) => {
        const { apiUrl = '' } = serverData;

        let tableInst = null;
        const ts = {};
        let fp = null;
        const KEYS = { status: 'st', campaign: 'cp', category: 'cat', province: 'pv', from: 'from', to: 'to' };
        const EMPTY = { search: '', status: '', campaign: '', category: '', province: '', from: '', to: '' };
        const optText = (inst, v) => inst?.options?.[v]?.text?.replace(/^(—\s)+/, '') ?? v;
        const dmy = (v) => (v ? v.split('-').reverse().join('/') : '');

        return {
            filters: { ...EMPTY },

            get hasFilters() {
                return Object.values(this.filters).some(Boolean);
            },

            get activeChips() {
                const chips = [], f = this.filters;
                if (f.search) chips.push({ key: 'search', label: (t('Tìm:') + ' ') + f.search });
                if (f.status) chips.push({ key: 'status', label: optText(ts.status, f.status) });
                if (f.campaign) chips.push({ key: 'campaign', label: t('Chiến dịch:') + ' ' + optText(ts.campaign, f.campaign) });
                if (f.category) chips.push({ key: 'category', label: t('Danh mục:') + ' ' + optText(ts.category, f.category) });
                if (f.province) chips.push({ key: 'province', label: t('Tỉnh:') + ' ' + optText(ts.province, f.province) });
                if (f.from || f.to) chips.push({ key: 'range', label: dmy(f.from) + ' – ' + dmy(f.to) });
                return chips;
            },

            init() {
                const p = new URLSearchParams(location.search);
                if (p.has('q')) this.filters.search = p.get('q');
                Object.entries(KEYS).forEach(([k, q]) => { if (p.has(q)) this.filters[k] = p.get(q); });
                this.$nextTick(() => { this._setup(); this._initTomSelects(); this._initRange(); this._initCoverage(); });
            },

            _initTomSelects() {
                const make = createTs;
                [['status', 'ts-status', t('Tất cả trạng thái')], ['campaign', 'ts-campaign', t('Tất cả chiến dịch')], ['category', 'ts-category', t('Tất cả danh mục')], ['province', 'ts-province', t('Tất cả tỉnh/thành')]]
                    .forEach(([key, id, placeholder]) => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        ts[key] = make(el, {
                            placeholder,
                            maxOptions: null,
                            items: this.filters[key] ? [this.filters[key]] : [],
                            onChange: (v) => { this.filters[key] = v || ''; this.onFilterChange(); },
                        });
                    });
            },

            _initRange() {
                const el = this.$refs.range;
                if (!el || !window.initDateRangePicker) return;
                const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                fp = window.initDateRangePicker(el, {
                    allowInput: false,
                    disableMobile: true,
                    defaultDate: [this.filters.from, this.filters.to].filter(Boolean),
                    onClose: (dates) => {
                        const from = dates[0] ? iso(dates[0]) : '';
                        const to = dates[1] ? iso(dates[1]) : from;
                        if (from === this.filters.from && to === this.filters.to) return;
                        this.filters.from = from;
                        this.filters.to = to;
                        this.onFilterChange();
                    },
                });
                fp.l10n = { ...fp.l10n, rangeSeparator: ' → ' };
                if (fp.selectedDates.length) fp.setDate(fp.selectedDates, false);
            },

            _initCoverage() {
                const el = document.querySelector('[data-cov-picker]');
                if (!el || !window.createTs) return;
                const current = el.value;
                window.createTs(el, {
                    plugins: [],
                    maxOptions: null,
                    onChange: (v) => { if (v && v !== current) window.location.href = v; },
                });
            },

            quick(patch) {
                this.filters = { ...this.filters, status: '', campaign: '', ...patch };
                ts.status?.setValue(this.filters.status, true);
                ts.campaign?.setValue(this.filters.campaign, true);
                this.onFilterChange();
                document.getElementById('event-table')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },

            _setup() {
                const self = this;

                tableInst = new window.Tabulator('#event-table', {
                    ajaxURL:    apiUrl,
                    ajaxConfig: { headers: { 'X-Requested-With': 'XMLHttpRequest' } },
                    ajaxParams() {
                        const p = {}, f = self.filters;
                        if (f.search) p.search = f.search;
                        if (f.status) p.status = f.status;
                        if (f.campaign) p.campaign = f.campaign;
                        if (f.category) p.category_id = f.category;
                        if (f.province) p.province_code = f.province;
                        if (f.from) p.from = f.from;
                        if (f.to) p.to = f.to;
                        return p;
                    },
                    ajaxResponse: (_u, _p, res) => res,
                    ajaxError: (error) => console.error('[event] API error', error),

                    pagination:             true,
                    paginationMode:         'remote',
                    paginationSize:         20,
                    paginationSizeSelector: [10, 20, 50, 100],
                    paginationCounter:      'rows',
                    sortMode:               'remote',
                    initialSort:            [{ column: 'created_at', dir: 'desc' }],

                    layout:           'fitColumns',
                    responsiveLayout: 'collapse',
                    movableColumns:   true,

                    locale: 'vi-VN',
                    langs: {
                        'vi-VN': {
                            pagination: {
                                page_size: t('Dòng/trang'), page_title: t('Trang'),
                                first: '«', last: '»', prev: '‹', next: '›',
                                first_title: t('Trang đầu'), last_title: t('Trang cuối'),
                                prev_title: t('Trang trước'), next_title: t('Trang sau'),
                                counter: { showing: '', of: t('trong'), rows: t('dòng'), pages: t('trang') },
                            },
                        },
                    },

                    columns: COLUMNS,
                    placeholder: '<div class="py-16 text-center opacity-40">'
                        + '<svg class="w-12 h-12 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>'
                        + ('<p class="text-sm">' + t('Không có sự kiện phù hợp') + '</p></div>'),
                });

                window.eventTable = tableInst;
            },

            onFilterChange() {
                const p = new URLSearchParams(), f = this.filters;
                if (f.search) p.set('q', f.search);
                Object.entries(KEYS).forEach(([k, q]) => { if (f[k]) p.set(q, f[k]); });
                const cov = new URLSearchParams(location.search).get('cov');
                if (cov) p.set('cov', cov);
                const qs = p.toString();
                history.replaceState(null, '', qs ? '?' + qs : location.pathname);
                tableInst?.replaceData();
            },

            clearSearch() { this.filters.search = ''; this.onFilterChange(); },

            removeChip(key) {
                if (key === 'search') this.filters.search = '';
                if (key === 'range') { this.filters.from = ''; this.filters.to = ''; fp?.clear(false); }
                if (ts[key]) { this.filters[key] = ''; ts[key].setValue('', true); }
                this.onFilterChange();
            },

            reset() {
                this.filters = { ...EMPTY };
                Object.values(ts).forEach((inst) => inst.setValue('', true));
                fp?.clear(false);
                this.onFilterChange();
            },
        };
    });
});

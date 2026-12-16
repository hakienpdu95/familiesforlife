import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js';
import 'flatpickr/dist/plugins/monthSelect/style.css';
import { createTs } from '@shared/tom-select-factory.js';

import { t } from '../../../../../../resources/js/shared/i18n.js';
function esc(v) {
    if (v == null) return '';
    return String(v)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

const EMPTY = '<span class="text-base-content/25 text-xs">—</span>';

const COLUMNS = [
    {
        title: '★', field: 'is_featured', width: 60, hozAlign: 'center', sorter: 'boolean',
        formatter(cell) {
            return cell.getValue()
                ? ('<span class="text-warning text-lg leading-none" title="' + t('Nổi bật') + '">★</span>')
                : '<span class="text-base-content/20">☆</span>';
        },
    },
    {
        title: t('Mã'), field: 'province_code', width: 80, hozAlign: 'center', sorter: 'string',
        formatter(cell) {
            return '<span class="font-mono text-sm">' + esc(cell.getValue()) + '</span>';
        },
    },
    {
        title: t('Tỉnh/Thành phố'), field: 'name', minWidth: 220, sorter: 'string',
        formatter(cell) {
            const d = cell.getRow().getData();
            let html = '<span class="font-medium text-sm">' + esc(d.name) + '</span>';
            if (d.is_spotlight) html += ' <span class="badge badge-success badge-xs align-middle">' + t('Tâm điểm') + '</span>';
            if (d.short_name && d.short_name !== d.name) html += '<div class="text-xs text-base-content/40">' + esc(d.short_name) + '</div>';
            return html;
        },
    },
    {
        title: 'Slug', field: 'slug', minWidth: 140, headerSort: false,
        formatter(cell) {
            const d = cell.getRow().getData();
            if (!d.slug) return EMPTY;
            const slug = '<span class="font-mono text-xs">' + esc(d.slug) + '</span>';
            return d.public_url
                ? '<a href="' + esc(d.public_url) + '" target="_blank" rel="noopener" class="link link-hover">' + slug + '</a>'
                : slug;
        },
    },
    {
        title: t('Loại'), field: 'place_type', width: 140, sorter: 'string',
        formatter(cell) {
            const d = cell.getRow().getData();
            return '<span class="badge badge-sm ' + esc(d.place_type_badge) + '">' + esc(d.place_type_label) + '</span>';
        },
    },
    {
        title: t('Màu chủ đạo'), field: 'theme_color', width: 130, headerSort: false,
        formatter(cell) {
            const v = cell.getValue();
            if (!v) return EMPTY;
            return '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-4 h-4 rounded-full border border-base-300" style="background:' + esc(v) + '"></span><span class="font-mono text-xs">' + esc(v) + '</span></span>';
        },
    },
    {
        title: t('Vùng'), field: 'region', minWidth: 160, headerSort: false,
        formatter(cell) {
            return esc(cell.getValue()) || EMPTY;
        },
    },
    {
        title: t('Hoạt động'), field: 'activities_total', width: 130, hozAlign: 'center', headerSort: false,
        formatter(cell) {
            const d = cell.getRow().getData();
            if (!d.activities_total) return EMPTY;
            const days = d.activities_next_days;
            const cls = days === null ? 'badge-ghost' : (days <= 30 ? 'badge-error badge-soft' : (days <= 90 ? 'badge-warning badge-soft' : 'badge-ghost'));
            return '<a href="' + esc(d.activities_url) + '" class="inline-flex items-center gap-1.5 hover:underline"><span class="font-semibold tabular-nums">' + d.activities_total + '</span>'
                + (days !== null ? '<span class="badge badge-xs ' + cls + '">' + t(':d ngày').replace(':d', days) + '</span>' : '') + '</a>';
        },
    },
    {
        title: t('Trạng thái'), field: 'is_active', width: 140, hozAlign: 'center', sorter: 'boolean',
        formatter(cell) {
            return cell.getValue()
                ? ('<span class="badge badge-sm badge-success">' + t('Hoạt động') + '</span>')
                : ('<span class="badge badge-sm badge-ghost">' + t('Ngừng') + '</span>');
        },
    },
    {
        title: '', field: 'id', width: 96, hozAlign: 'center', headerSort: false, frozen: true,
        formatter(cell) {
            const d = cell.getRow().getData();
            if (!d.can_update) return '';
            return '<a href="' + esc(d.campaign_url) + ('" class="btn btn-ghost btn-xs btn-square" title="' + t('Chiến dịch & nhận diện') + '">')
                + '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21V4m0 0h13l-2 4 2 4H3"/></svg>'
                + '</a>'
                + '<a href="' + esc(d.edit_url) + ('" class="btn btn-ghost btn-xs btn-square" title="' + t('Sửa') + '">')
                + '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>'
                + '</a>';
        },
    },
];

document.addEventListener('alpine:init', () => {
    Alpine.data('provinceListPage', (serverData = {}) => {
        const { apiUrl = '' } = serverData;

        let tableInst    = null;
        let tsRegion     = null;
        let tsPlaceType  = null;
        let tsIsFeatured = null;
        let tsIsActive   = null;

        const emptyFilters = () => ({ search: '', region_id: '', place_type: '', is_active: '', is_featured: '' });
        const optText = (ts, v) => ts?.options?.[v]?.text ?? v;

        return {
            filters: emptyFilters(),

            get hasFilters() {
                const f = this.filters;
                return !!(f.search || f.region_id || f.place_type || f.is_active !== '' || f.is_featured !== '');
            },

            get activeChips() {
                const chips = [], f = this.filters;
                if (f.search)             chips.push({ key: 'search',      label: (t('Tìm:') + ' ') + f.search });
                if (f.region_id)          chips.push({ key: 'region_id',   label: optText(tsRegion, f.region_id) });
                if (f.place_type)         chips.push({ key: 'place_type',  label: optText(tsPlaceType, f.place_type) });
                if (f.is_featured !== '') chips.push({ key: 'is_featured', label: optText(tsIsFeatured, f.is_featured) });
                if (f.is_active !== '')   chips.push({ key: 'is_active',   label: optText(tsIsActive, f.is_active) });
                return chips;
            },

            init() {
                this.loadState();
                this.$nextTick(() => { this._setup(); this._initTomSelects(); });
            },

            _initTomSelects() {
                const regionEl     = document.getElementById('ts-region');
                const placeTypeEl  = document.getElementById('ts-place_type');
                const isFeaturedEl = document.getElementById('ts-is_featured');
                const isActiveEl   = document.getElementById('ts-is_active');
                if (!regionEl || !placeTypeEl || !isFeaturedEl || !isActiveEl) return;

                tsRegion = createTs(regionEl, {
                    placeholder: t('Tất cả vùng'),
                    onChange() { regionEl.dispatchEvent(new Event('change', { bubbles: true })); },
                });

                tsPlaceType = createTs(placeTypeEl, {
                    placeholder: t('Tất cả loại'),
                    onChange() { placeTypeEl.dispatchEvent(new Event('change', { bubbles: true })); },
                });

                tsIsFeatured = createTs(isFeaturedEl, {
                    placeholder: t('Tất cả'),
                    onChange() { isFeaturedEl.dispatchEvent(new Event('change', { bubbles: true })); },
                });

                tsIsActive = createTs(isActiveEl, {
                    placeholder: t('Tất cả trạng thái'),
                    onChange() { isActiveEl.dispatchEvent(new Event('change', { bubbles: true })); },
                });
            },

            _setup() {
                const self = this;

                tableInst = new window.Tabulator('#province-table', {
                    ajaxURL:    apiUrl,
                    ajaxConfig: { headers: { 'X-Requested-With': 'XMLHttpRequest' } },
                    ajaxParams() {
                        const p = {}, f = self.filters;
                        if (f.search)           p.search     = f.search;
                        if (f.region_id)        p.region_id  = f.region_id;
                        if (f.place_type)       p.place_type = f.place_type;
                        if (f.is_active !== '') p.is_active  = f.is_active;
                        if (f.is_featured !== '') p.is_featured = f.is_featured;
                        return p;
                    },
                    ajaxResponse: (_u, _p, res) => res,
                    ajaxError: (error) => console.error('[province] API error', error),

                    pagination:             true,
                    paginationMode:         'remote',
                    paginationSize:         50,
                    paginationSizeSelector: [10, 25, 50, 100],
                    paginationCounter:      'rows',
                    sortMode:               'remote',
                    initialSort:            [{ column: 'province_code', dir: 'asc' }],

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
                    placeholder: ('<div class="py-16 text-center opacity-40"><p class="text-sm">' + t('Chưa có tỉnh thành nào') + '</p></div>'),
                });

                window.provinceTable = tableInst;
            },

            loadState() {
                const p = new URLSearchParams(location.search);
                if (p.has('q'))  this.filters.search     = p.get('q');
                if (p.has('rg')) this.filters.region_id  = p.get('rg');
                if (p.has('pt')) this.filters.place_type = p.get('pt');
                if (p.has('ac')) this.filters.is_active  = p.get('ac');
                if (p.has('ft')) this.filters.is_featured = p.get('ft');
            },

            saveState() {
                const p = new URLSearchParams(), f = this.filters;
                if (f.search)           p.set('q',  f.search);
                if (f.region_id)        p.set('rg', f.region_id);
                if (f.place_type)       p.set('pt', f.place_type);
                if (f.is_active !== '') p.set('ac', f.is_active);
                if (f.is_featured !== '') p.set('ft', f.is_featured);
                const qs = p.toString();
                history.replaceState(null, '', qs ? '?' + qs : location.pathname);
            },

            refresh()        { tableInst?.replaceData(); },
            onFilterChange() { this.saveState(); this.refresh(); },
            clearSearch()    { this.filters.search = ''; this.saveState(); this.refresh(); },

            removeChip(key) {
                if (key === 'search')      this.filters.search = '';
                if (key === 'region_id')   { this.filters.region_id = ''; tsRegion?.setValue('', true); }
                if (key === 'place_type')  { this.filters.place_type = ''; tsPlaceType?.setValue('', true); }
                if (key === 'is_featured') { this.filters.is_featured = ''; tsIsFeatured?.setValue('', true); }
                if (key === 'is_active')   { this.filters.is_active = ''; tsIsActive?.setValue('', true); }
                this.saveState();
                this.refresh();
            },

            reset() {
                this.filters = emptyFilters();
                tsRegion?.setValue('', true);
                tsPlaceType?.setValue('', true);
                tsIsFeatured?.setValue('', true);
                tsIsActive?.setValue('', true);
                history.replaceState(null, '', location.pathname);
                this.refresh();
            },
        };
    });
});

document.addEventListener('alpine:init', () => {
    Alpine.data('activityRadar', ({ rows = [], window: win = 'rolling', from = '', to = '' } = {}) => {
        const KEY = 'ps.radar';
        const saved = JSON.parse(localStorage.getItem(KEY) || '{}');
        let timer = null;
        return {
            open: saved.open ?? true,
            gran: saved.gran ?? 'month',
            sort: saved.sort ?? 'soon',
            filtersOpen: saved.filtersOpen ?? true,
            loading: false,
            init() {
                this.$watch(() => [this.open, this.gran, this.sort, this.filtersOpen], () => localStorage.setItem(KEY, JSON.stringify({
                    open: this.open, gran: this.gran, sort: this.sort, filtersOpen: this.filtersOpen,
                })));
                this.$nextTick(() => { this._initSelects(); this._initRange(); });
            },
            get order() {
                const list = [...rows];
                const cmpName = (a, b) => a.name.localeCompare(b.name);
                if (this.sort === 'name') list.sort(cmpName);
                else if (this.sort === 'count') list.sort((a, b) => b.count - a.count || cmpName(a, b));
                else list.sort((a, b) => (a.next ?? 1e9) - (b.next ?? 1e9) || b.count - a.count || cmpName(a, b));
                return Object.fromEntries(list.map((r, i) => [r.key, i]));
            },
            rank(key) { return this.order[key] ?? 999; },
            submit(delay = 350) {
                clearTimeout(timer);
                timer = setTimeout(() => { this.loading = true; this.$refs.form.requestSubmit(); }, delay);
            },
            preset(key) {
                this.$refs.window.value = key;
                this.$refs.from.value = '';
                this.$refs.to.value = '';
                this.submit(0);
            },
            _initSelects() {
                if (!window.createTs) return;
                const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
                const campaign = this.$refs.campaign;
                if (campaign) {
                    window.createTs(campaign, {
                        plugins: [],
                        maxOptions: null,
                        render: {
                            option: (d) => {
                                const o = campaign.querySelector(`option[value="${CSS.escape(d.value)}"]`)?.dataset || {};
                                return `<div class="flex items-center gap-2 py-0.5"><span class="min-w-0 flex-1 truncate">${esc(d.text)}</span>`
                                    + (o.spotlight === '1' ? `<span class="badge badge-success badge-xs">${esc(t('Tâm điểm'))}</span>` : '')
                                    + (o.count ? `<span class="badge badge-ghost badge-xs">${esc(o.count)}</span>` : '') + '</div>';
                            },
                            item: (d) => `<div class="truncate">${esc(d.text)}</div>`,
                        },
                        onChange: () => this.submit(0),
                    });
                }
                this.$root.querySelectorAll('select[data-radar-multi]').forEach((el) => {
                    window.createTs(el, {
                        plugins: ['remove_button', 'clear_button'],
                        maxOptions: null,
                        hideSelected: true,
                        closeAfterSelect: false,
                        placeholder: el.getAttribute('placeholder'),
                        onChange: () => this.submit(),
                    });
                });
            },
            _initRange() {
                const el = this.$refs.range;
                if (!el || !window.initDateRangePicker || el._flatpickr) return;
                const toDate = (ym) => (ym ? new Date(+ym.slice(0, 4), +ym.slice(5, 7) - 1, 1) : null);
                const ym = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                const now = new Date();
                const paint = (inst) => setTimeout(() => {
                    const [a, b] = inst.selectedDates;
                    const ka = a ? a.getFullYear() * 12 + a.getMonth() : null;
                    const kb = b ? b.getFullYear() * 12 + b.getMonth() : ka;
                    inst.calendarContainer.querySelectorAll('.flatpickr-monthSelect-month').forEach((cell, i) => {
                        const k = inst.currentYear * 12 + i;
                        cell.classList.toggle('startRange', k === ka);
                        cell.classList.toggle('endRange', k === kb && b);
                        cell.classList.toggle('selected', k === ka || (b && k === kb));
                        cell.classList.toggle('inRange', ka !== null && k > ka && k < kb);
                        cell.classList.toggle('today', inst.currentYear === now.getFullYear() && i === now.getMonth());
                    });
                }, 0);
                const fp = window.initDateRangePicker(el, {
                    allowInput: false,
                    disableMobile: true,
                    plugins: [monthSelectPlugin({ shorthand: true, dateFormat: 'm/Y', altFormat: 'm/Y' })],
                    defaultDate: [toDate(from), toDate(to)].filter(Boolean),
                    onOpen: (d, s2, inst) => { const first = inst.selectedDates[0]; if (first) inst.changeYear(first.getFullYear()); paint(inst); },
                    onYearChange: (d, s2, inst) => paint(inst),
                    onChange: (d, s2, inst) => paint(inst),
                    onClose: (dates) => {
                        if (!dates.length) return;
                        const [a, b] = dates.length === 2 ? dates : [dates[0], dates[0]];
                        const nf = ym(a);
                        const nt = ym(b);
                        if (nf === from && nt === to) return;
                        this.$refs.window.value = 'custom';
                        this.$refs.from.value = nf;
                        this.$refs.to.value = nt;
                        this.submit(0);
                    },
                });
                fp.l10n = { ...fp.l10n, rangeSeparator: ' → ' };
                if (fp.selectedDates.length) fp.setDate(fp.selectedDates, false);
            },
        };
    });
});

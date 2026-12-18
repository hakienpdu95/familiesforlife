import { EMPTY, badge, enhanceSelects, esc, qty, remoteTable, vnd } from '../shared.js';
import { t } from '../../../../../../resources/js/shared/i18n.js';

function tierFor(tiers, q) {
    return (tiers || []).find((tier) => q >= tier.min_qty && (tier.max_qty == null || q <= tier.max_qty)) ?? null;
}

const COLUMNS = [
    { title: t('Sản phẩm'), field: 'product_name', minWidth: 160, formatter: (c) => { const d = c.getRow().getData(); return '<span class="font-medium">' + esc(d.product_name) + '</span><span class="block text-xs text-base-content/50">' + esc(d.pack_spec ?? '') + (d.moq ? ' · MOQ ' + qty(d.moq) : '') + '</span>'; } },
    { title: t('Cơ sở'), field: 'subject_name', minWidth: 130, formatter: (c) => { const d = c.getRow().getData(); return '<span class="text-xs">' + esc(d.subject_name) + '<span class="block text-base-content/50">' + esc(d.province_name ?? '') + '</span></span>'; } },
    { title: t('Dư địa'), field: 'state_label', width: 100, formatter: (c) => { const d = c.getRow().getData(); return badge(d.state_label, d.state_badge, 'badge-xs'); } },
    { title: t('Bậc giá hiện hành'), field: 'tiers', minWidth: 150, headerSort: false, formatter: (c) => { const d = c.getRow().getData(); return (d.tiers || []).map((x) => '<span class="block text-xs">' + qty(x.min_qty) + '–' + (x.max_qty == null ? '∞' : qty(x.max_qty)) + ': ' + vnd(x.unit_price) + '/' + esc(d.unit) + '</span>').join('') || EMPTY; } },
    { title: t('Số lượng'), field: 'quantity', width: 100, frozen: true, hozAlign: 'right', editor: 'number', editorParams: { min: 0, step: 1 }, cssClass: 'bg-base-200/40', formatter: (c) => (c.getValue() ? qty(c.getValue()) : '<span class="text-base-content/30 text-xs">' + esc(t('Nhập SL')) + '</span>') },
    { title: t('Thành tiền dự kiến'), field: 'line_total', width: 130, frozen: true, hozAlign: 'right', headerSort: false, formatter: (c) => { const d = c.getRow().getData(); const q = Number(d.quantity) || 0; if (!q) return EMPTY; const tier = tierFor(d.tiers, q); return tier ? vnd(q * tier.unit_price) : '<span class="text-error text-xs">' + esc(t('Ngoài bậc giá')) + '</span>'; } },
];

document.addEventListener('alpine:init', () => {
    Alpine.data('tradePoolQuoteCreate', ({ apiUrl, oldQuantities = {} } = {}) => {
        let table = null;
        let built = false;
        let lastQuery = null;

        return {
            filters: { search: '', category_id: '' },
            selectedCount: 0,
            total: 0,

            init() {
                this.$nextTick(() => {
                    enhanceSelects(this.$root);
                    const self = this;
                    table = remoteTable(this.$refs.table, {
                        apiUrl,
                        remote: false,
                        columns: COLUMNS,
                        emptyText: t('Chưa có SKU nào đủ điều kiện báo giá (cần: cơ sở đủ điều kiện, SKU niêm yết, có bảng giá).'),
                        params() {
                            const p = {};
                            if (self.filters.search) p.search = self.filters.search;
                            if (self.filters.category_id) p.category_id = self.filters.category_id;
                            return p;
                        },
                        ajaxResponse: (_u, _p, res) => (res.data || []).map((d) => ({ ...d, quantity: Number(oldQuantities[d.uuid]) || null })),
                        index: 'uuid',
                        responsiveLayout: false,
                        pagination: true,
                        paginationSize: 25,
                    });
                    table.on('tableBuilt', () => {
                        built = true;
                        lastQuery = this.queryKey();
                    });
                    table.on('dataProcessed', () => this.recompute());
                    table.on('cellEdited', (cell) => {
                        oldQuantities[cell.getRow().getData().uuid] = cell.getValue();
                        cell.getRow().reformat();
                        this.recompute();
                    });
                });
            },

            recompute() {
                const entries = Object.entries(oldQuantities).filter(([, v]) => Number(v) > 0);
                this.selectedCount = entries.length;
                this.total = (table?.getData() || []).reduce((sum, d) => {
                    const q = Number(oldQuantities[d.uuid]) || 0;
                    const tier = q ? tierFor(d.tiers, q) : null;
                    return sum + (tier ? q * tier.unit_price : 0);
                }, 0);
            },

            formatTotal() {
                return Number(this.total).toLocaleString('vi-VN') + ' đ';
            },

            queryKey() {
                return JSON.stringify([this.filters.search || '', String(this.filters.category_id || '')]);
            },

            onFilterChange() {
                const key = this.queryKey();
                if (!built || key === lastQuery) return;
                lastQuery = key;
                table.setData();
            },

            beforeSubmit(event) {
                const holder = this.$refs.quantities;
                holder.innerHTML = '';
                Object.entries(oldQuantities).filter(([, v]) => Number(v) > 0).forEach(([uuid, v]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'quantities[' + uuid + ']';
                    input.value = v;
                    holder.appendChild(input);
                });
                if (!holder.children.length) {
                    event.preventDefault();
                    alert(t('Chọn ít nhất một sản phẩm và nhập số lượng.'));
                }
            },
        };
    });
});

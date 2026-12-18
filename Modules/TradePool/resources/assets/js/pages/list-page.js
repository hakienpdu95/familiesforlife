import { enhancePageSizeSelect } from '@shared/tom-select-factory.js';
import { enhanceSelects, esc, remoteTable } from '../shared.js';
import { COLUMN_SETS, LOCAL_COLUMN_SETS } from './columns.js';
import { t } from '../../../../../../resources/js/shared/i18n.js';

document.addEventListener('alpine:init', () => {
    Alpine.data('tradePoolList', ({ apiUrl, columns, filters = {}, labels = {}, initialSort = [], emptyText = '', remote = true } = {}) => {
        let table = null;
        const blank = () => Object.fromEntries(Object.keys(filters).map((k) => [k, typeof filters[k] === 'boolean' ? false : '']));

        return {
            filters: { ...blank(), ...filters },

            get hasFilters() {
                return Object.values(this.filters).some((v) => v !== '' && v !== false && v != null);
            },

            get activeChips() {
                return Object.entries(this.filters)
                    .filter(([, v]) => v !== '' && v !== false && v != null)
                    .map(([key, v]) => {
                        const el = this.$root.querySelector('[data-filter="' + key + '"]');
                        let text = v === true ? (labels[key] ?? key) : v;
                        if (el?.tomselect) text = el.tomselect.options?.[v]?.text ?? v;
                        return { key, label: key === 'search' ? t('Tìm:') + ' ' + v : text };
                    });
            },

            init() {
                const url = new URLSearchParams(location.search);
                Object.keys(this.filters).forEach((k) => {
                    if (!url.has(k)) return;
                    this.filters[k] = typeof this.filters[k] === 'boolean' ? url.get(k) === '1' : url.get(k);
                });

                this.$nextTick(() => {
                    enhanceSelects(this.$root);
                    Object.entries(this.filters).forEach(([k, v]) => {
                        const el = this.$root.querySelector('[data-filter="' + k + '"]');
                        if (el?.tomselect && v) el.tomselect.setValue(v, true);
                    });

                    const self = this;
                    table = remoteTable(this.$refs.table, {
                        apiUrl,
                        remote,
                        columns: COLUMN_SETS[columns],
                        initialSort,
                        emptyText,
                        params() {
                            const p = {};
                            Object.entries(self.filters).forEach(([k, v]) => {
                                if (v === true) p[k] = 1;
                                else if (v !== '' && v !== false && v != null) p[k] = v;
                            });
                            return p;
                        },
                    });
                    window.tradePoolTable = table;
                });
            },

            saveState() {
                const p = new URLSearchParams();
                Object.entries(this.filters).forEach(([k, v]) => {
                    if (v === true) p.set(k, '1');
                    else if (v !== '' && v !== false && v != null) p.set(k, v);
                });
                const qs = p.toString();
                history.replaceState(null, '', qs ? '?' + qs : location.pathname);
            },

            onFilterChange() {
                this.saveState();
                table?.setData();
            },

            setFilter(key, value) {
                this.filters[key] = this.filters[key] === value ? '' : value;
                this.$root.querySelector('[data-filter="' + key + '"]')?.tomselect?.setValue(this.filters[key], true);
                this.onFilterChange();
            },

            removeChip(key) {
                this.filters[key] = typeof this.filters[key] === 'boolean' ? false : '';
                this.$root.querySelector('[data-filter="' + key + '"]')?.tomselect?.setValue('', true);
                this.onFilterChange();
            },

            reset() {
                this.filters = blank();
                this.$root.querySelectorAll('[data-filter]').forEach((el) => el.tomselect?.setValue('', true));
                this.onFilterChange();
            },
        };
    });
});

document.addEventListener('alpine:init', () => {
    Alpine.data('tradePoolLocalTable', ({ columns, data = [], hide = [], emptyText = '', pageSize = 25 } = {}) => ({
        init() {
            this.$nextTick(() => {
                const table = new window.Tabulator(this.$refs.table, {
                    data,
                    layout: 'fitColumns',
                    responsiveLayout: false,
                    pagination: data.length > pageSize,
                    paginationSize: pageSize,
                    columns: LOCAL_COLUMN_SETS[columns].filter((col) => !hide.includes(col.field)),
                    placeholder: '<div class="py-8 text-center opacity-40"><p class="text-sm">' + esc(emptyText || t('Không có dữ liệu')) + '</p></div>',
                });
                enhancePageSizeSelect(table);
            });
        },
    }));
});

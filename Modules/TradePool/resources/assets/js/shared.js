import { createTs, enhancePageSizeSelect } from '@shared/tom-select-factory.js';
import { renderCategoryTreeOption } from '@shared/ts-tree-option.js';
import { t } from '../../../../../resources/js/shared/i18n.js';

export function esc(v) {
    if (v == null) return '';
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

export const EMPTY = '<span class="text-base-content/25 text-xs">—</span>';

export function qty(v) {
    if (v == null || v === '') return EMPTY;
    return Number(v).toLocaleString('vi-VN', { maximumFractionDigits: 2 });
}

export function vnd(v) {
    if (v == null || v === '') return EMPTY;
    return Number(v).toLocaleString('vi-VN', { maximumFractionDigits: 0 }) + ' đ';
}

export function badge(label, cls, size = 'badge-sm') {
    return label ? '<span class="badge ' + size + ' badge-soft ' + esc(cls) + '">' + esc(label) + '</span>' : EMPTY;
}

export function link(url, text, cls = 'link link-hover font-medium') {
    return url ? '<a href="' + esc(url) + '" class="' + cls + '">' + esc(text) + '</a>' : esc(text);
}

export function stars(n) {
    return n ? '<span class="text-warning text-xs">' + '★'.repeat(Number(n)) + '</span>' : '';
}

export function enhanceSelect(el) {
    if (!el || el.tomselect) return el?.tomselect ?? null;

    const opts = {
        placeholder: el.dataset.tsPlaceholder || el.querySelector('option[value=""]')?.textContent?.trim() || t('Chọn...'),
        maxOptions: null,
        onChange() { el.dispatchEvent(new Event('change', { bubbles: true })); },
    };

    if (el.hasAttribute('data-ts-tree')) {
        opts.sortField = [{ field: '$order' }];
        opts.render = { option: renderCategoryTreeOption };
    }

    if (el.hasAttribute('data-ts-keep-order')) {
        opts.sortField = [{ field: '$order' }];
    }

    if (el.required || el.hasAttribute('data-ts-no-clear')) {
        opts.plugins = [];
    }

    if (el.multiple) {
        opts.plugins = ['remove_button'];
    }

    return createTs(el, opts);
}

export function enhanceSelects(root = document) {
    root.querySelectorAll('select[data-ts]').forEach(enhanceSelect);
}

const LANGS = {
    'vi-VN': {
        pagination: {
            page_size: t('Dòng/trang'), page_title: t('Trang'),
            first: '«', last: '»', prev: '‹', next: '›',
            first_title: t('Trang đầu'), last_title: t('Trang cuối'),
            prev_title: t('Trang trước'), next_title: t('Trang sau'),
            counter: { showing: '', of: t('trong'), rows: t('dòng'), pages: t('trang') },
        },
    },
};

export function remoteTable(el, { apiUrl, columns, params, initialSort, emptyText, remote = true, ...rest }) {
    const options = {
        ajaxURL: apiUrl,
        ajaxConfig: { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } },
        ajaxParams: params,
        ajaxResponse: (_u, _p, res) => (remote ? res : res.data),
        ajaxError: (error) => console.error('[trade-pool] API error', error),
        layout: 'fitColumns',
        responsiveLayout: 'collapse',
        locale: 'vi-VN',
        langs: LANGS,
        columns,
        placeholder: '<div class="py-16 text-center opacity-40"><p class="text-sm">' + esc(emptyText || t('Không có dữ liệu')) + '</p></div>',
        ...rest,
    };

    if (remote) {
        Object.assign(options, {
            pagination: true,
            paginationMode: 'remote',
            paginationSize: 20,
            paginationSizeSelector: [10, 20, 50, 100],
            paginationCounter: 'rows',
            sortMode: 'remote',
            initialSort: initialSort ?? [],
        });
    }

    const table = new window.Tabulator(el, options);
    enhancePageSizeSelect(table);

    return table;
}

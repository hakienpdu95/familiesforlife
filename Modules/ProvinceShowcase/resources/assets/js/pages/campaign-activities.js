import { t } from '../../../../../../resources/js/shared/i18n.js';

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function iso(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function parseTsv(text) {
    const rows = [];
    let row = [];
    let cell = '';
    let quoted = false;
    const src = String(text ?? '').replace(/\r\n?/g, '\n');
    for (let i = 0; i < src.length; i++) {
        const c = src[i];
        if (quoted) {
            if (c === '"' && src[i + 1] === '"') { cell += '"'; i++; }
            else if (c === '"') quoted = false;
            else cell += c;
        } else if (c === '"' && cell === '') quoted = true;
        else if (c === '\t') { row.push(cell); cell = ''; }
        else if (c === '\n') { row.push(cell); rows.push(row); row = []; cell = ''; }
        else cell += c;
    }
    if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
    return rows
        .map((r) => r.map((v) => v.replace(/\s+/g, ' ').trim()))
        .filter((r) => r.some(Boolean))
        .map((r) => (r.length >= 7 ? r.slice(1, 7) : r.slice(0, 6)));
}

const BLANK = {
    id: null, group_id: '', organizer_province_id: '', organizer_name: '', title: '', time_label: '',
    starts_on: '', ends_on: '', date_precision: 'unknown', is_lunar: false, venue_text: '', venue_province_id: '',
    venue_country: '', format: '', host_agency: '', partner_agencies: '', status: 'planned', tags: [],
    extra_fields: {}, source_ref: '', notes: '', events: [],
};

document.addEventListener('alpine:init', () => {
    Alpine.data('campaignActivitiesPage', (cfg = {}) => {
        const {
            rows = [], groups = [], fieldsByGroup = {}, isHost = false, provinceId = null, routes = {},
            reopen = null, highlight = null, picker = [], pickerCurrent = null, tags = [], provinces = [],
            labels = {}, facetLabels = {},
        } = cfg;
        const EMPTY = { q: '', status: '', tag: '', organizer: '', venue: '', host: '', missing: '', group: 0, bucket: '', period: '' };
        const ROMAN = ['I', 'II', 'III', 'IV'];
        const periodLabel = (p) => (p.includes('-Q') ? t('Quý :q/:y').replace(':q', ROMAN[+p.split('-Q')[1] - 1]).replace(':y', p.split('-Q')[0]) : t('T:m/:y').replace(':m', +p.split('-')[1]).replace(':y', p.split('-')[0]));
        const initialPeriod = new URLSearchParams(window.location.search).get('period') || '';
        const byId = new Map(rows.map((r) => [r.id, r]));
        const STORE = 'ps.activities.groupBy';

        return {
            filter: { ...EMPTY, period: /^\d{4}-(\d{2}|Q[1-4])$/.test(initialPeriod) ? initialPeriod : '' },
            selected: [],
            bulkAction: 'status',
            bulkStatus: '',
            bulkGroup: '',
            groupBy: localStorage.getItem(STORE) || 'organizer',
            visible: new Set(rows.map((r) => r.id)),
            visibleCount: rows.length,
            highlight,
            drawer: false,
            form: { ...BLANK },
            extra: {},
            groupModal: false,
            groupForm: { id: null, name: '', code: '', parent_id: '', province_id: isHost ? '' : provinceId, description: '', fields: [] },
            importOpen: false,
            importText: '',
            importSkipHeader: true,
            importGroup: '',
            importSource: '',
            deleteTarget: '',
            _ts: {},

            init() {
                this.refresh();
                this.$watch('filter', () => this.refresh(), { deep: true });
                this.$watch('groupBy', (v) => localStorage.setItem(STORE, v));
                this.$nextTick(() => {
                    this._initPicker();
                    this._initFilterSelects();
                    this._initFormSelects();
                    this._initDates();
                    if (reopen?.type === 'activity') this.openForm(reopen.data, true);
                    if (reopen?.type === 'group') this.openGroup(reopen.data, true);
                    if (reopen?.type === 'import') this.importOpen = true;
                    if (this.highlight) document.getElementById('activity-' + this.highlight)?.scrollIntoView({ block: 'center' });
                });
            },

            match(r) {
                const f = this.filter;
                if (f.q && !r.search.includes(f.q.trim().toLowerCase())) return false;
                if (f.status && r.status !== f.status) return false;
                if (f.tag && !(r.tags || []).includes(f.tag)) return false;
                if (f.organizer && r.organizer_key !== f.organizer) return false;
                if (f.bucket && r.bucket !== f.bucket) return false;
                if (f.period && !(f.period.includes('-Q') ? r.quarters : r.months).includes(f.period)) return false;
                if (f.venue && r.venue_key !== f.venue) return false;
                if (f.host && r.host_agency !== f.host) return false;
                if (f.missing && r.ready[f.missing]) return false;
                if (f.group === -1 && r.group_id) return false;
                if (f.group > 0 && !this.groupScope(f.group).has(r.group_id)) return false;
                return true;
            },

            groupScope(id) {
                return new Set(groups.filter((g) => g.path.includes(id)).map((g) => g.id));
            },

            refresh() {
                const next = new Set();
                rows.forEach((r) => { if (this.match(r)) next.add(r.id); });
                this.visible = next;
                this.visibleCount = next.size;
            },

            shows(id) { return this.visible.has(id); },
            anyVisible(ids) { return ids.some((id) => this.visible.has(id)); },
            countVisible(ids) { return ids.filter((id) => this.visible.has(id)).length; },
            get filtered() { return Object.entries(this.filter).some(([k, v]) => (k === 'group' ? v !== 0 : !!v)); },

            get chips() {
                return Object.entries(this.filter)
                    .filter(([k, v]) => (k === 'group' ? v !== 0 : !!v))
                    .map(([k, v]) => ({ key: k, label: (labels[k] || k) + ': ' + (k === 'period' ? periodLabel(v) : ((facetLabels[k] || {})[v] ?? v)) }));
            },

            clearFilter(key) {
                this.filter[key] = EMPTY[key];
                if (key === 'organizer') this._ts.filterOrganizer?.clear(true);
            },

            get allSelected() {
                return this.visibleCount > 0 && [...this.visible].every((id) => this.selected.includes(id));
            },

            toggleAll(on) {
                this.selected = on ? [...new Set([...this.selected, ...this.visible])] : this.selected.filter((id) => !this.visible.has(id));
            },

            toggleSelect(id) {
                this.selected = this.selected.includes(id) ? this.selected.filter((x) => x !== id) : [...this.selected, id];
            },

            exportUrl(onlySelected) {
                const ids = onlySelected ? this.selected : (this.filtered ? [...this.visible] : []);
                return routes.export + (ids.length ? '&ids=' + ids.join(',') : '');
            },

            reset() {
                this.filter = { ...EMPTY };
                Object.entries(this._ts).forEach(([k, ts]) => { if (k.startsWith('filter')) ts.clear(true); });
            },

            toggle(key, value) {
                this.filter[key] = this.filter[key] === value ? (key === 'group' ? 0 : '') : value;
                if (key === 'organizer') this._ts.filterOrganizer?.setValue(this.filter.organizer, true);
            },

            get fields() { return fieldsByGroup[this.form.group_id] || []; },

            get formAction() {
                return this.form.id ? routes.update.replace('__ID__', this.form.id) : routes.store;
            },

            openForm(data = {}, fromOld = false) {
                const src = typeof data === 'number' ? byId.get(data) : data;
                const merged = { ...BLANK, ...(src || {}) };
                merged.tags = Array.isArray(merged.tags) ? merged.tags : String(merged.tags || '').split(';').filter(Boolean);
                merged.is_lunar = merged.is_lunar === true || merged.is_lunar === '1' || merged.is_lunar === 1;
                if (!isHost) merged.organizer_province_id = provinceId;
                this.form = merged;
                this.extra = { ...(fromOld ? (src?.extra || {}) : (merged.extra_fields || {})) };
                this.drawer = true;
                this.$nextTick(() => {
                    this._ts.organizer?.setValue(merged.organizer_province_id ? String(merged.organizer_province_id) : '', true);
                    this._ts.venue?.setValue(merged.venue_province_id ? String(merged.venue_province_id) : '', true);
                    const tagTs = this._ts.tags;
                    if (tagTs) {
                        merged.tags.forEach((tg) => { if (!tagTs.options[tg]) tagTs.addOption({ value: tg, text: tg }); });
                        tagTs.setValue(merged.tags, true);
                    }
                    const fp = this.$refs.dates?._flatpickr;
                    if (fp) fp.setDate([merged.starts_on, merged.ends_on].filter(Boolean), false);
                    this.$refs.titleInput?.focus();
                });
            },

            duplicate() {
                const copy = { ...this.form, id: null, events: [], source_ref: '' };
                this.openForm(copy, false);
                this.extra = { ...this.form.extra_fields };
            },

            closeForm() { this.drawer = false; },

            onTimeLabel() {
                if (this.form.date_precision !== 'day') this.clearDates();
            },

            clearDates() {
                this.form.starts_on = '';
                this.form.ends_on = '';
                this.$refs.dates?._flatpickr?.clear(false);
            },

            eventUrl(id) { return routes.eventCreate.replace('__ID__', id); },

            confirmDelete() {
                if (!this.form.id || !confirm(t('Xoá hoạt động này? Sự kiện đã liên kết vẫn được giữ, chỉ bỏ liên kết.'))) return;
                const form = this.$refs.deleteForm;
                form.action = routes.destroy.replace('__ID__', this.form.id);
                form.submit();
            },

            openGroup(data = null, fromOld = false) {
                const g = typeof data === 'number' ? groups.find((x) => x.id === data) : data;
                this.groupForm = {
                    id: g?.id ?? g?.group_id ?? null,
                    name: g?.name ?? '',
                    code: g?.code ?? '',
                    parent_id: g?.parent_id ?? '',
                    province_id: isHost ? (g?.province_id ?? '') : provinceId,
                    description: g?.description ?? '',
                    fields: (g?.fields || []).map((f) => ({
                        label: f.label ?? '', key: f.key ?? '', type: f.type ?? 'text',
                        options: Array.isArray(f.options) ? f.options.join('; ') : (f.options ?? ''),
                        required: f.required === true || f.required === '1',
                    })),
                };
                this.groupModal = true;
            },

            groupParentOptions() {
                const id = this.groupForm.id;
                return groups.filter((g) => !id || !g.path.includes(id));
            },

            addField() { this.groupForm.fields.push({ label: '', key: '', type: 'text', options: '', required: false }); },
            removeField(i) { this.groupForm.fields.splice(i, 1); },

            canEditGroup(g) { return isHost || g.province_id === provinceId; },

            confirmDeleteGroup() {
                if (!this.groupForm.id || !confirm(t('Xoá nhóm này? Hoạt động và nhóm con sẽ được chuyển lên nhóm cha.'))) return;
                const form = this.$refs.deleteGroupForm;
                form.action = routes.groupDestroy.replace('__ID__', this.groupForm.id);
                form.submit();
            },

            get importRows() {
                const parsed = parseTsv(this.importText);
                return this.importSkipHeader ? parsed.slice(1) : parsed;
            },

            get importJson() { return JSON.stringify(this.importRows); },

            _initPicker() {
                const el = this.$refs.campaignPicker;
                if (!el || !window.createTs) return;
                window.createTs(el, {
                    plugins: [],
                    options: picker,
                    items: pickerCurrent ? [pickerCurrent] : [],
                    valueField: 'value',
                    labelField: 'name',
                    searchField: ['name', 'year', 'host'],
                    maxOptions: null,
                    render: {
                        option: (o) => `<div class="flex items-center gap-2 py-0.5"><span class="w-10 shrink-0 font-bold tabular-nums">${esc(o.year)}</span><span class="min-w-0 flex-1"><span class="block truncate">${esc(o.name)}</span><span class="block text-xs opacity-60">${esc(o.meta)}</span></span>${o.spotlight ? `<span class="badge badge-success badge-xs">${esc(t('Tâm điểm'))}</span>` : ''}</div>`,
                        item: (o) => `<div class="max-w-[16rem] truncate"><span class="mr-1.5 font-bold tabular-nums">${esc(o.year)}</span>${esc(o.name)}</div>`,
                    },
                    onChange: (v) => { if (v && v !== pickerCurrent) window.location.href = v; },
                });
            },

            _initFilterSelects() {
                if (!window.createTs) return;
                const org = this.$refs.filterOrganizer;
                if (org) {
                    this._ts.filterOrganizer = window.createTs(org, {
                        maxOptions: null,
                        onChange: (v) => { this.filter.organizer = v || ''; },
                    });
                }
            },

            _initFormSelects() {
                if (!window.createTs) return;
                const provinceOpts = { valueField: 'id', labelField: 'name', searchField: ['name'], options: provinces.map((p) => ({ id: String(p.id), name: p.name })), maxOptions: null };
                if (this.$refs.organizerSelect) {
                    this._ts.organizer = window.createTs(this.$refs.organizerSelect, {
                        ...provinceOpts,
                        onChange: (v) => { this.form.organizer_province_id = v || ''; },
                    });
                }
                if (this.$refs.venueSelect) {
                    this._ts.venue = window.createTs(this.$refs.venueSelect, {
                        ...provinceOpts,
                        onChange: (v) => { this.form.venue_province_id = v || ''; },
                    });
                }
                if (this.$refs.tagsSelect) {
                    this._ts.tags = window.createTs(this.$refs.tagsSelect, {
                        create: true,
                        persist: false,
                        createOnBlur: true,
                        maxItems: 12,
                        options: tags.map((tg) => ({ value: tg, text: tg })),
                        plugins: ['remove_button'],
                        onChange: (v) => { this.form.tags = Array.isArray(v) ? v : String(v || '').split(',').filter(Boolean); },
                    });
                }
            },

            _initDates() {
                const el = this.$refs.dates;
                if (!el || !window.initDateRangePicker || el._flatpickr) return;
                const fp = window.initDateRangePicker(el, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd/m/Y',
                    altInputClass: el.className,
                    allowInput: false,
                    disableMobile: true,
                    onChange: (dates) => {
                        this.form.starts_on = dates[0] ? iso(dates[0]) : '';
                        this.form.ends_on = dates[1] ? iso(dates[1]) : this.form.starts_on;
                        if (dates.length && this.form.date_precision === 'unknown') this.form.date_precision = 'day';
                    },
                });
                fp.l10n = { ...fp.l10n, rangeSeparator: ' → ' };
            },
        };
    });
});

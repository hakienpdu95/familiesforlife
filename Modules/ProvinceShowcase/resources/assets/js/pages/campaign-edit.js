import { t } from '../../../../../../resources/js/shared/i18n.js';

const HEX = /^#[0-9a-f]{6}$/;
const DARK = '#111827';
const SECTIONS = ['general', 'logo', 'palette', 'stats', 'milestones', 'legal'];

function luminance(hex) {
    const [r, g, b] = [1, 3, 5].map((i) => {
        const v = parseInt(hex.slice(i, i + 2), 16) / 255;
        return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrast(a, b) {
    const la = luminance(a);
    const lb = luminance(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

function textOn(hex) {
    return contrast(hex, '#ffffff') >= contrast(hex, DARK) ? '#ffffff' : DARK;
}

function dmy(iso) {
    if (!iso) return '';
    const [y, m, d] = String(iso).slice(0, 10).split('-');
    return d && m && y ? `${d}/${m}/${y}` : iso;
}

function iso(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

document.addEventListener('alpine:init', () => {
    Alpine.data('campaignEditPage', (serverData = {}) => {
        const {
            fields = {},
            palette = {},
            defaults = {},
            stats = [],
            milestones = [],
            minContrast = 4.5,
            logo = null,
            today = iso(new Date()),
            upcomingLimit = 3,
            errorSections = [],
            spotlight = false,
            picker = [],
            pickerCurrent = null,
            pickerLabels = {},
        } = serverData;

        let uid = 0;
        const key = () => ++uid;
        const blankMilestone = () => ({ _k: key(), _open: true, title: '', starts_on: '', ends_on: '', date_label: '', venue: '', host: '', is_tentative: true });

        return {
            f: { year: '', badge: '', name_vi: '', name_en: '', theme_vi: '', theme_en: '', intro: '', starts_on: '', ends_on: '', legal_reference: '', legal_url: '', directing_agencies: '', source_note: '', ...fields },
            palette: { ...defaults, ...palette },
            stats: stats.map((s) => ({ _k: key(), label: '', value: '', kind: 'actual', ...s })),
            milestones: milestones.map((m) => ({ _k: key(), _open: false, title: '', starts_on: '', ends_on: '', date_label: '', venue: '', host: '', ...m, is_tentative: !!m.is_tentative })),
            minContrast,
            logoPreview: logo,
            hasStoredLogo: !!logo,
            removeLogo: false,
            spotlight: !!spotlight,
            errorSections,
            today,
            upcomingLimit,
            active: errorSections[0] || 'general',
            dirty: false,
            msFilter: 'all',
            msSearch: '',

            init() {
                window.addEventListener('beforeunload', (e) => {
                    if (this.dirty) { e.preventDefault(); e.returnValue = ''; }
                });
                this.$nextTick(() => {
                    this._observeSections();
                    this._initPeriodPicker();
                    this._initAgencies();
                    this._initFilter();
                    this._initLogo();
                    this._initPicker();
                    if (this.errorSections[0]) this.go(this.errorSections[0]);
                });
            },

            markDirty() { this.dirty = true; },
            submitting() { this.dirty = false; },

            go(section) {
                document.getElementById('sec-' + section)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.active = section;
            },

            _observeSections() {
                const io = new IntersectionObserver((entries) => {
                    const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                    if (visible[0]) this.active = visible[0].target.id.replace('sec-', '');
                }, { rootMargin: '-15% 0px -70% 0px' });
                SECTIONS.forEach((s) => { const el = document.getElementById('sec-' + s); if (el) io.observe(el); });
            },

            _range(el, getStart, getEnd, set) {
                if (!window.initDateRangePicker || !el || el._flatpickr) return;
                const fp = window.initDateRangePicker(el, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd/m/Y',
                    altInputClass: el.className,
                    allowInput: false,
                    disableMobile: true,
                    defaultDate: [getStart(), getEnd()].filter(Boolean),
                    onChange: (dates) => {
                        set(dates[0] ? iso(dates[0]) : '', dates[1] && iso(dates[1]) !== iso(dates[0]) ? iso(dates[1]) : '');
                        this.markDirty();
                    },
                });
                fp.l10n = { ...fp.l10n, rangeSeparator: ' → ' };
                if (fp.selectedDates.length) fp.setDate(fp.selectedDates, false);
            },

            _initPeriodPicker() {
                this._range(this.$refs.period, () => this.f.starts_on, () => this.f.ends_on, (s, e) => { this.f.starts_on = s; this.f.ends_on = e; });
            },

            milestonePicker(el, m) {
                this.$nextTick(() => this._range(el, () => m.starts_on, () => m.ends_on, (s, e) => { m.starts_on = s; m.ends_on = e; }));
            },

            _initAgencies() {
                const el = this.$refs.agencies;
                if (!el || !window.createTs) return;
                const items = String(this.f.directing_agencies || '').split(';').map((s) => s.trim()).filter(Boolean);
                window.createTs(el, {
                    create: true,
                    persist: false,
                    createOnBlur: true,
                    delimiter: ';',
                    plugins: ['remove_button'],
                    placeholder: t('Nhập tên cơ quan rồi Enter'),
                    options: items.map((v) => ({ value: v, text: v })),
                    items,
                    onChange: (v) => { this.f.directing_agencies = v; this.markDirty(); },
                });
            },

            _initFilter() {
                const el = this.$refs.msFilter;
                if (!el || !window.createTs) return;
                window.createTs(el, {
                    allowEmptyOption: false,
                    controlInput: null,
                    plugins: [],
                    onChange: (v) => { this.msFilter = v || 'all'; },
                });
            },

            _initPicker() {
                const el = this.$refs.campaignPicker;
                if (!el || !window.createTs) return;
                const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
                const badge = (o) => (o.spotlight ? `<span class="badge badge-success badge-xs ml-1">${esc(pickerLabels.spotlight)}</span>` : '')
                    + (o.running ? `<span class="badge badge-info badge-soft badge-xs ml-1">${esc(pickerLabels.running)}</span>` : '');
                window.createTs(el, {
                    plugins: [],
                    options: picker,
                    items: pickerCurrent ? [pickerCurrent] : [],
                    valueField: 'value',
                    labelField: 'name',
                    searchField: ['name', 'year'],
                    sortField: [{ field: 'year', direction: 'desc' }],
                    placeholder: pickerCurrent ? '' : pickerLabels.new,
                    maxOptions: null,
                    render: {
                        option: (o) => `<div class="flex items-center gap-2 py-0.5"><span class="w-10 shrink-0 font-bold tabular-nums">${esc(o.year)}</span><span class="min-w-0 flex-1 truncate">${esc(o.name)}</span>${badge(o)}</div>`,
                        item: (o) => `<div class="max-w-[14rem] truncate"><span class="mr-1.5 font-bold tabular-nums">${esc(o.year)}</span>${esc(o.name)}</div>`,
                    },
                    onChange: (v) => { if (v && v !== pickerCurrent) window.location.href = v; },
                });
            },

            _initLogo() {
                const el = this.$refs.logo;
                if (!el || !window.initFilePond) return;
                window.initFilePond(el, {
                    allowMultiple: false,
                    maxFiles: 1,
                    storeAsFile: true,
                    credits: false,
                    maxFileSize: '4MB',
                    acceptedFileTypes: ['image/png', 'image/jpeg', 'image/webp'],
                    imagePreviewMaxHeight: 160,
                    labelIdle: t('Kéo thả logo chính thức vào đây hoặc') + ' <span class="filepond--label-action">' + t('chọn file') + '</span>',
                    onaddfile: (error, item) => {
                        if (error) return;
                        this.logoPreview = URL.createObjectURL(item.file);
                        this.removeLogo = false;
                        this.markDirty();
                    },
                    onremovefile: () => {
                        this.logoPreview = this.hasStoredLogo ? serverData.logo : null;
                        this.markDirty();
                    },
                });
            },

            valid(hex) { return HEX.test(String(hex || '').toLowerCase()); },

            color(name) {
                const v = String(this.palette[name] || '').toLowerCase();
                return HEX.test(v) ? v : defaults[name];
            },

            get buttonText() { return textOn(this.color('primary')); },
            get buttonRatio() { return contrast(this.color('primary'), this.buttonText); },
            get surfaceRatio() { return contrast(this.color('primary'), this.color('surface')); },
            ratioLabel(r) { return r.toFixed(2) + ':1'; },
            ok(r) { return r >= this.minContrast; },

            get showLogo() { return !!this.logoPreview && !this.removeLogo; },

            get displayName() { return this.f.name_vi || t('Tên chiến dịch'); },

            dateText(m) {
                if (m.date_label) return m.date_label;
                if (!m.starts_on) return t('Chưa chọn ngày');
                return m.ends_on && m.ends_on !== m.starts_on ? `${dmy(m.starts_on)} – ${dmy(m.ends_on)}` : dmy(m.starts_on);
            },

            periodText() {
                if (!this.f.starts_on) return '—';
                return this.f.ends_on ? `${dmy(this.f.starts_on)} – ${dmy(this.f.ends_on)}` : dmy(this.f.starts_on);
            },

            status(m) {
                if (!m.starts_on) return 'draft';
                const end = m.ends_on || m.starts_on;
                if (end < this.today) return 'past';
                if (m.starts_on <= this.today) return 'ongoing';
                return 'upcoming';
            },

            statusLabel(m) {
                return { draft: t('Thiếu ngày'), past: t('Đã qua'), ongoing: t('Đang diễn ra'), upcoming: t('Sắp tới') }[this.status(m)];
            },

            statusClass(m) {
                return { draft: 'badge-error badge-soft', past: 'badge-ghost', ongoing: 'badge-success', upcoming: 'badge-info badge-soft' }[this.status(m)];
            },

            get sortedMilestones() {
                return [...this.milestones].filter((m) => m.starts_on).sort((a, b) => a.starts_on.localeCompare(b.starts_on));
            },

            get previewMilestones() {
                const rows = this.sortedMilestones;
                const up = rows.filter((m) => (m.ends_on || m.starts_on) >= this.today).slice(0, this.upcomingLimit);
                return up.length ? up : rows.slice(-this.upcomingLimit);
            },

            get counts() {
                const c = { all: this.milestones.length, upcoming: 0, ongoing: 0, past: 0, draft: 0, tentative: 0 };
                this.milestones.forEach((m) => { c[this.status(m)]++; if (m.is_tentative) c.tentative++; });
                return c;
            },

            matches(m) {
                const q = this.msSearch.trim().toLowerCase();
                if (q && ![m.title, m.venue, m.host, m.date_label].join(' ').toLowerCase().includes(q)) return false;
                if (this.msFilter === 'all') return true;
                if (this.msFilter === 'tentative') return m.is_tentative;
                if (this.msFilter === 'upcoming') return ['upcoming', 'ongoing'].includes(this.status(m));
                return this.status(m) === this.msFilter;
            },

            get visibleCount() { return this.milestones.filter((m) => this.matches(m)).length; },

            get checks() {
                return {
                    general: !!(this.f.year && this.f.name_vi && this.f.theme_vi),
                    logo: this.showLogo,
                    palette: this.ok(this.buttonRatio) && this.ok(this.surfaceRatio),
                    stats: this.stats.length > 0 && this.stats.every((s) => s.label && s.value),
                    milestones: this.milestones.length > 0 && this.counts.draft === 0,
                    legal: !!(this.f.legal_reference && this.f.directing_agencies),
                };
            },

            get progress() {
                const v = Object.values(this.checks);
                return Math.round((v.filter(Boolean).length / v.length) * 100);
            },

            hasError(section) { return this.errorSections.includes(section); },

            addStat() {
                if (this.stats.length < 4) { this.stats.push({ _k: key(), label: '', value: '', kind: 'target' }); this.markDirty(); }
            },

            removeStat(i) { this.stats.splice(i, 1); this.markDirty(); },

            move(list, i, dir) {
                const j = i + dir;
                if (j < 0 || j >= list.length) return;
                [list[i], list[j]] = [list[j], list[i]];
                this.markDirty();
            },

            addMilestone() {
                if (this.milestones.length >= 40) return;
                this.msFilter = 'all';
                this.msSearch = '';
                this.milestones.push(blankMilestone());
                this.markDirty();
                this.$nextTick(() => this.$refs.msList?.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
            },

            duplicateMilestone(i) {
                const src = this.milestones[i];
                this.milestones.splice(i + 1, 0, { ...src, _k: key(), _open: true, title: src.title + ' ' + t('(bản sao)') });
                this.markDirty();
            },

            removeMilestone(i) {
                if (!window.confirm(t('Xoá mốc sự kiện này?'))) return;
                this.milestones.splice(i, 1);
                this.markDirty();
            },

            sortMilestones() {
                this.milestones.sort((a, b) => (a.starts_on || '9999').localeCompare(b.starts_on || '9999'));
                this.markDirty();
            },

            toggleAll(open) { this.milestones.forEach((m) => { m._open = open; }); },

            confirmDelete(event) {
                if (!window.confirm(t('Xoá chiến dịch này? Logo đã tải lên cũng bị xoá.'))) event.preventDefault();
                else this.dirty = false;
            },
        };
    });
});

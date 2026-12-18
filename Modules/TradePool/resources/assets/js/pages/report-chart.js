import { t } from '../../../../../../resources/js/shared/i18n.js';

const money = (v) => Number(v).toLocaleString('vi-VN', { maximumFractionDigits: 0 }) + ' đ';

function render(el) {
    const data = JSON.parse(el.dataset.chart || '[]');
    const chart = window.ECharts.init(el);
    const color = getComputedStyle(document.documentElement);
    const success = color.getPropertyValue('--color-success').trim() || '#16a34a';
    const muted = color.getPropertyValue('--color-warning').trim() || '#f59e0b';

    chart.setOption({
        tooltip: { trigger: 'axis', valueFormatter: money },
        legend: { bottom: 0 },
        grid: { left: 8, right: 8, top: 16, bottom: 36, containLabel: true },
        xAxis: { type: 'category', data: data.map((r) => r.month) },
        yAxis: { type: 'value', axisLabel: { formatter: (v) => (v >= 1e9 ? (v / 1e9).toLocaleString('vi-VN') + ' tỷ' : v >= 1e6 ? (v / 1e6).toLocaleString('vi-VN') + ' tr' : v.toLocaleString('vi-VN')) } },
        series: [
            { name: t('Doanh thu xác thực'), type: 'bar', stack: 'rev', data: data.map((r) => r.verified), itemStyle: { color: success } },
            { name: t('Chưa đối soát'), type: 'bar', stack: 'rev', data: data.map((r) => r.unreconciled), itemStyle: { color: muted } },
        ],
    });

    new ResizeObserver(() => chart.resize()).observe(el);
}

function boot() {
    document.querySelectorAll('[data-trade-report-chart]').forEach(render);
}

if (window.ECharts) boot();
else document.addEventListener('echarts:ready', boot, { once: true });

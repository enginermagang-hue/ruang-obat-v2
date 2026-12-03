import Alpine from 'alpinejs';
import { trans } from './i18n';

/**
 * Opsi dasar bersama untuk grafik dashboard.
 *
 * Animasi dimatikan bila pengguna meminta `prefers-reduced-motion`.
 */
function baseOptions({ legend = false } = {}) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: reduceMotion ? false : { duration: 400 },
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: {
                display: legend,
                position: 'bottom',
                labels: { boxWidth: 12, boxHeight: 12, color: '#64748b', font: { size: 11 } },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: '#64748b', font: { size: 11 } },
            },
            y: {
                beginAtZero: true,
                ticks: { color: '#64748b', font: { size: 11 } },
                grid: { color: '#e2e8f0' },
            },
        },
    };
}

/**
 * Grafik tren mutasi (masuk/keluar) dan pemakaian 6 bulan.
 *
 * `chart.js` diimpor dinamis; data sudah dinormalisasi di server
 * (`DashboardSummary::usageTrend()`).
 */
Alpine.data('usageTrendChart', (trend = null) => ({
    chart: null,

    async init() {
        if (!trend || !this.$refs.canvas) {
            return;
        }

        const { default: Chart } = await import('chart.js/auto');
        const options = baseOptions({ legend: true });

        this.chart = new Chart(this.$refs.canvas, {
            type: 'bar',
            data: {
                labels: trend.labels ?? [],
                datasets: [
                    {
                        type: 'bar',
                        label: trans('js.dashboard.trend_in'),
                        data: trend.incoming ?? [],
                        backgroundColor: '#059669',
                        borderRadius: 4,
                        maxBarThickness: 32,
                    },
                    {
                        type: 'bar',
                        label: trans('js.dashboard.trend_out'),
                        data: trend.outgoing ?? [],
                        backgroundColor: '#f59e0b',
                        borderRadius: 4,
                        maxBarThickness: 32,
                    },
                    {
                        type: 'line',
                        label: trans('js.dashboard.trend_usage'),
                        data: trend.usage ?? [],
                        borderColor: '#0f172a',
                        backgroundColor: '#0f172a',
                        borderWidth: 2,
                        pointRadius: 2,
                        tension: 0.35,
                        fill: false,
                    },
                ],
            },
            options,
        });
    },

    destroy() {
        this.chart?.destroy();
        this.chart = null;
    },
}));

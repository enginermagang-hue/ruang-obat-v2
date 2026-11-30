import Alpine from 'alpinejs';

/**
 * Grafik sebaran ED di dashboard.
 *
 * `chart.js` sengaja diimpor dinamis agar hanya terunduh di halaman dashboard
 * non-Pustu (lihat aturan Tech-Stack §3.4). Animasi dimatikan bila pengguna
 * meminta `prefers-reduced-motion`.
 */
Alpine.data('expiryChart', (buckets = null) => ({
    chart: null,

    async init() {
        if (!buckets || !this.$refs.canvas) {
            return;
        }

        const { default: Chart } = await import('chart.js/auto');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.chart = new Chart(this.$refs.canvas, {
            type: 'bar',
            data: {
                labels: ['Kedaluwarsa', '< 6 bulan', '6–12 bulan', '> 12 bulan'],
                datasets: [
                    {
                        label: 'Jumlah lot',
                        data: [buckets.expired ?? 0, buckets.lt6 ?? 0, buckets.m6_12 ?? 0, buckets.gt12 ?? 0],
                        backgroundColor: ['#dc2626', '#f59e0b', '#fbbf24', '#059669'],
                        borderRadius: 6,
                        maxBarThickness: 48,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : { duration: 400 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` ${context.parsed.y} lot`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
                        grid: { color: '#e2e8f0' },
                    },
                },
            },
        });
    },

    destroy() {
        this.chart?.destroy();
        this.chart = null;
    },
}));

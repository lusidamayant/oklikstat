import '../css/indicators.css';

const series = JSON.parse(document.getElementById('stat-series').textContent);
async function mountCharts() {
    const [{ createApp }, { default: IndicatorChart }] = await Promise.all([
        import('vue'), import('./IndicatorChart.vue'),
    ]);
    for (const root of document.querySelectorAll('[data-chart], [data-spark]')) {
        const topic = root.dataset.chart ?? root.dataset.spark;
        createApp(IndicatorChart, {
            metrics: series[topic] ?? [],
            color: getComputedStyle(root).getPropertyValue('--stat-line').trim(),
            mini: root.hasAttribute('data-spark'),
        }).mount(root);
    }
}

function loadCharts() {
    mountCharts().catch(() => {
        const loading = document.querySelector('.stat-loading');
        if (loading) loading.textContent = 'Grafik gagal dimuat. Gunakan Unduh Data untuk melihat angkanya.';
    });
}

const section = document.getElementById('indikator');
if (section && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        observer.disconnect();
        loadCharts();
    }, { rootMargin: '400px' });
    observer.observe(section);
} else {
    loadCharts();
}

document.querySelector('[data-share]')?.addEventListener('click', async () => {
    const feedback = document.querySelector('[data-feedback]');
    const url = document.querySelector('link[rel="canonical"]').href;
    feedback.textContent = '';
    if (navigator.share) {
        try {
            await navigator.share({ title: document.title, url });
            return;
        } catch (error) {
            if (error.name === 'AbortError') return;
        }
    }
    try {
        await navigator.clipboard.writeText(url);
        feedback.textContent = 'Tautan berhasil disalin.';
    } catch {
        feedback.textContent = 'Salin tautan ini: ' + url;
    }
});

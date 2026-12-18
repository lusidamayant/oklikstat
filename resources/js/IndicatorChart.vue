<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Chart, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Filler } from 'chart.js';

Chart.register(CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Filler);

const { metrics, color, mini } = defineProps({ metrics: Array, color: String, mini: Boolean });
const active = ref(0);
const metric = computed(() => metrics[active.value]);
const rows = computed(() => metric.value?.rows ?? []);
const table = ref(false);
const failed = ref(false);
const canvas = ref(null);
let chart;

function draw() {
    chart?.destroy();
    if (table.value || !canvas.value || !rows.value.length) return;
    const points = rows.value;
    try {
        chart = new Chart(canvas.value, {
            type: 'line',
            data: {
                labels: points.map(point => point.year),
                datasets: [{
                    data: points.map(point => point.value),
                    borderColor: color, borderWidth: mini ? 2.5 : 3,
                    pointBackgroundColor: '#fff', pointBorderColor: color,
                    pointRadius: mini ? 3 : 5, pointHoverRadius: 7, pointHitRadius: 18,
                    fill: 'start',
                    backgroundColor({ chart }) {
                        const area = chart.chartArea;
                        if (!area) return color + '18';
                        const gradient = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        gradient.addColorStop(0, color + '40');
                        gradient.addColorStop(1, color + '02');
                        return gradient;
                    },
                }],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 550 },
                layout: { padding: { top: mini ? 6 : 28, left: mini ? 6 : 32, right: mini ? 6 : 32 } },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, border: { display: false },
                        ticks: { maxRotation: 0, autoSkip: false, color: '#556981', font: { size: mini ? 10 : 12 } } },
                    y: { grace: '12%', ticks: { display: false }, border: { display: false },
                        grid: { display: !mini, color: '#e5edf6' } },
                },
                plugins: {
                    tooltip: { enabled: !mini, displayColors: false, padding: 12,
                        callbacks: { label: ctx => points[ctx.dataIndex].label } },
                },
            },
            plugins: mini ? [] : [{
                id: 'values',
                afterDatasetsDraw(chart) {
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.fillStyle = '#193653';
                    ctx.textAlign = 'center';
                    ctx.font = chart.width < 300 ? '600 10px Poppins, sans-serif' : '600 12px Poppins, sans-serif';
                    chart.getDatasetMeta(0).data.forEach(({ x, y }, i) => {
                        const text = points[i].value.toLocaleString('id-ID', { minimumFractionDigits: metric.value.digits })
                            + (metric.value.unit === '%' ? '%' : '');
                        const half = ctx.measureText(text).width / 2 + 2;
                        ctx.fillText(text, Math.max(half, Math.min(chart.width - half, x)), y - 13);
                    });
                    ctx.restore();
                },
            }],
        });
    } catch {
        failed.value = true;
        table.value = true;
    }
}

function showChart() {
    failed.value = false;
    table.value = false;
}

const trigger = document.querySelector('[data-show-chart]');
onMounted(() => {
    draw();
    if (!mini) trigger?.addEventListener('click', showChart);
});
watch([active, table], () => nextTick(draw));
onUnmounted(() => {
    chart?.destroy();
    trigger?.removeEventListener('click', showChart);
});
</script>

<template>
    <template v-if="!mini">
        <div class="stat-toolbar">
            <h2>Perkembangan indikator</h2>
            <div class="stat-tabs" role="group" aria-label="Tampilan data">
                <button :aria-pressed="!table" @click="showChart">Grafik</button>
                <button :aria-pressed="table" @click="table = true">Tabel</button>
            </div>
        </div>
        <select v-if="metrics.length" v-model="active" aria-label="Pilih indikator">
            <option v-for="(entry, index) in metrics" :key="entry.name" :value="index">{{ entry.name }} ({{ entry.unit }})</option>
        </select>
        <p v-if="metric" class="stat-unit">{{ metric.name }} · {{ metric.unit === 'Rp' ? 'Rupiah' : metric.unit }}</p>
        <p v-if="failed" role="alert">Grafik gagal dimuat. Data tersedia dalam tabel. <button class="link" @click="showChart">Coba lagi</button></p>
    </template>
    <p v-if="!rows.length" role="status">Data belum tersedia.</p>
    <div v-else-if="!table" class="stat-plot">
        <canvas ref="canvas" role="img" :aria-label="metric.name + ': ' + rows.map(r => r.year + ' ' + r.label).join(', ')"></canvas>
    </div>
    <table v-else-if="!mini">
        <caption class="sr-only">{{ metric.name }}</caption>
        <thead><tr><th>Tahun</th><th>Nilai indikator</th><th>Perubahan</th></tr></thead>
        <tbody>
            <tr v-for="point in rows" :key="point.year">
                <th scope="row">{{ point.year }}</th><td>{{ point.label }}</td><td>{{ point.change }}</td>
            </tr>
        </tbody>
    </table>
    <p v-if="!mini && rows.some((point, i) => i && point.year !== rows[i - 1].year + 1)" class="stat-source">
        Jarak antartahun tidak seragam. Tanda — berarti data tahun sebelumnya tidak tercantum.
    </p>
</template>

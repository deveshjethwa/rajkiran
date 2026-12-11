/**
 * Admin dashboard and report charts. Split out of app.js so the public website
 * never downloads Chart.js; app.js imports this only when a page has a chart.
 */
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const palette = { rose: '#a94b58', roseSoft: 'rgba(169,75,88,0.12)', gold: '#cfa553', goldSoft: 'rgba(207,165,83,0.18)', ink: '#85726a' };

export function initCharts(canvases) {
    canvases.forEach((canvas) => {
        if (canvas.chart) return;
        const config = JSON.parse(canvas.dataset.chart);
        const isDoughnut = config.type === 'doughnut';
        const colors = ['#a94b58', '#cfa553', '#d9838f', '#966d27', '#e8aab3', '#56453f', '#ecd8a4', '#8a3b47', '#c7ae8d', '#f4cdd3'];

        canvas.chart = new Chart(canvas, {
            type: config.type || 'line',
            data: {
                labels: config.labels,
                datasets: config.datasets.map((ds, i) => ({
                    tension: 0.4,
                    borderWidth: isDoughnut ? 0 : 2,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    fill: ds.fill ?? config.type === 'line',
                    borderColor: isDoughnut ? undefined : i === 0 ? palette.rose : palette.gold,
                    backgroundColor: isDoughnut ? colors : config.type === 'bar' ? (i === 0 ? palette.gold : palette.rose) : i === 0 ? palette.roseSoft : palette.goldSoft,
                    borderRadius: config.type === 'bar' ? 6 : 0,
                    maxBarThickness: 28,
                    ...ds,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: isDoughnut ? '68%' : undefined,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: isDoughnut || config.datasets.length > 1, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: palette.ink, font: { family: 'Jost' } } },
                    tooltip: {
                        backgroundColor: '#2a1f1d',
                        padding: 10,
                        titleFont: { family: 'Jost' },
                        bodyFont: { family: 'Jost' },
                        callbacks: config.money ? { label: (ctx) => `${ctx.dataset.label || ''}: ₹${Number(ctx.raw).toLocaleString('en-IN')}` } : {},
                    },
                },
                scales: isDoughnut ? {} : {
                    x: { grid: { display: false }, ticks: { color: palette.ink, font: { family: 'Jost', size: 11 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(133,114,106,0.1)' }, border: { display: false }, ticks: { color: palette.ink, font: { family: 'Jost', size: 11 }, callback: (v) => (config.money || config.datasets.some((d) => d.yAxisID === 'y1') ? '₹' + Number(v).toLocaleString('en-IN') : v) } },
                    ...(config.datasets.some((d) => d.yAxisID === 'y1')
                        ? { y1: { beginAtZero: true, position: 'right', grid: { display: false }, border: { display: false }, ticks: { precision: 0, color: palette.ink, font: { family: 'Jost', size: 11 } } } }
                        : {}),
                },
            },
        });
    });
}

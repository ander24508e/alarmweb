// Gráficos del resumen (Chart.js). Usa solo datos reales del servidor.
import {
    Chart, BarController, BarElement, CategoryScale, LinearScale,
    DoughnutController, ArcElement, Tooltip, Legend,
} from 'chart.js';
import { prefersReducedMotion } from './utils';

const dataElement = document.querySelector('[data-adm-chart-data]');

if (dataElement) {
    Chart.register(BarController, BarElement, CategoryScale, LinearScale, DoughnutController, ArcElement, Tooltip, Legend);

    const data = JSON.parse(dataElement.textContent);
    const css = getComputedStyle(document.documentElement);
    const color = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
    const palette = [color('--adm-primary', '#1640FF'), color('--adm-accent', '#3FBCF1'), '#001E4B', '#7B8CFF', '#0A8F4A', '#F5A524', '#D4213A', '#8E44AD', '#526078'];

    Chart.defaults.font.family = color('--adm-font', 'system-ui');
    Chart.defaults.font.size = 12;
    Chart.defaults.color = color('--adm-muted', '#526078');
    Chart.defaults.animation = prefersReducedMotion() ? false : { duration: 450 };

    const timeline = document.querySelector('[data-adm-chart="timeline"]');
    if (timeline) {
        new Chart(timeline, {
            type: 'bar',
            data: {
                labels: data.timeline.labels,
                datasets: [
                    { label: 'Contenido real', data: data.timeline.real, backgroundColor: palette[0], borderRadius: 4, maxBarThickness: 28 },
                    { label: 'Demostración', data: data.timeline.demo, backgroundColor: '#C9D2FF', borderRadius: 4, maxBarThickness: 28 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#E8ECF5' }, border: { display: false } },
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                    tooltip: { callbacks: { footer: (items) => `Total: ${items.reduce((sum, item) => sum + item.parsed.y, 0)}` } },
                },
            },
        });
    }

    const types = document.querySelector('[data-adm-chart="types"]');
    if (types) {
        new Chart(types, {
            type: 'doughnut',
            data: {
                labels: data.byType.labels,
                datasets: [{ data: data.byType.totals, backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }],
            },
            options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } },
        });
        document.querySelectorAll('.adm-legend-dot[data-index]').forEach((dot) => {
            dot.style.background = palette[Number(dot.dataset.index) % palette.length];
        });
    }
}

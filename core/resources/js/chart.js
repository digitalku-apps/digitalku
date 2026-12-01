// Charts (Chart.js, MIT). Loaded on demand by dk.js. Colors follow the brand
// tokens (--dk-*) and dark mode.
import Chart from 'chart.js/auto';

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

export function palette() {
    return ['primary', 'secondary', 'accent', 'success', 'warning', 'danger', 'info'].map((role) => css(`--dk-${role}-500`) || '#1677ff');
}

export function createChart(canvas, { type, labels, series, options = {} }) {
    const dark = document.documentElement.classList.contains('dark');
    const colors = palette();
    const text = dark ? css('--dk-gray-300') : css('--dk-gray-600');
    const grid = dark ? css('--dk-gray-800') : css('--dk-gray-200');
    const round = ['doughnut', 'pie', 'polarArea'].includes(type);

    const datasets = series.map((s, i) => {
        const color = s.color || colors[i % colors.length];
        return {
            label: s.name,
            data: s.data,
            borderColor: round ? (dark ? css('--dk-gray-900') : '#fff') : color,
            backgroundColor: round ? s.data.map((_, j) => colors[j % colors.length]) : type === 'line' && s.fill ? color + '33' : color,
            fill: !!s.fill,
            tension: 0.35,
            borderWidth: round ? 2 : type === 'line' ? 2 : 0,
            borderRadius: type === 'bar' ? 4 : 0,
            pointRadius: type === 'line' ? 0 : undefined,
            pointHoverRadius: 4,
        };
    });

    Chart.defaults.font.family = css('--dk-font-body') || undefined;

    return new Chart(canvas, {
        type,
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: series.length > 1 || round, position: 'bottom', labels: { color: text, usePointStyle: true } } },
            scales: round ? {} : {
                x: { grid: { display: false }, ticks: { color: text } },
                y: { grid: { color: grid }, ticks: { color: text }, beginAtZero: true },
            },
            ...(type === 'doughnut' ? { cutout: '70%' } : {}),
            ...options,
        },
    });
}

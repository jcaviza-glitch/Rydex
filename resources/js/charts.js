/**
 * Dashboard charts. Each canvas gets a small spec from Blade; this turns it into a themed Chart.js config.
 * Marks follow the design system: thin bars with 4px rounded ends, 2px lines, surface gaps between slices,
 * recessive grid, text in text colours (never the series colour), hover tooltips on every chart.
 */
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const tokens = {
    surface: '#151314',
    surface2: '#1e1b1c',
    line: '#2b2628',
    text: '#f4f1ee',
    muted: '#a79f9b',
    red: '#e0242f',
    redSoft: '#ff5a63',
    bar: '#5a4d50',
};

const pesoFull = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
const pesoShort = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', notation: 'compact', maximumFractionDigits: 1 });

const formats = {
    peso: (v) => pesoFull.format(v),
    pesoAxis: (v) => pesoShort.format(v),
    percent: (v) => `${v}%`,
    days: (v) => `${v} ${v === 1 ? 'day' : 'days'}`,
    count: (v) => `${v}`,
};

Chart.defaults.font.family = "'Barlow', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = tokens.muted;
Chart.defaults.borderColor = tokens.line;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 };

const tooltip = (format) => ({
    backgroundColor: tokens.surface2,
    borderColor: tokens.line,
    borderWidth: 1,
    titleColor: tokens.text,
    bodyColor: tokens.text,
    padding: 10,
    cornerRadius: 6,
    displayColors: false,
    titleFont: { family: "'Barlow Condensed', 'Barlow', sans-serif", size: 14, weight: '600' },
    callbacks: { label: (ctx) => formats[format](ctx.parsed.y ?? ctx.parsed.x ?? ctx.parsed) },
});

const grid = { color: tokens.line, drawTicks: false };
const quietAxis = { grid: { display: false }, border: { color: tokens.line }, ticks: { padding: 8 } };

function build(spec) {
    switch (spec.type) {
        case 'revenue':
            return {
                type: 'bar',
                data: {
                    labels: spec.labels,
                    datasets: [{
                        data: spec.values,
                        // The current month is the one red mark; earlier months stay quiet.
                        backgroundColor: spec.values.map((_, i) => (i === spec.values.length - 1 ? tokens.red : tokens.bar)),
                        hoverBackgroundColor: spec.values.map((_, i) => (i === spec.values.length - 1 ? tokens.redSoft : '#76676b')),
                        borderRadius: { topLeft: 4, topRight: 4 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 28,
                    }],
                },
                options: {
                    plugins: { legend: { display: false }, tooltip: tooltip('peso') },
                    scales: {
                        x: quietAxis,
                        y: { beginAtZero: true, grid, border: { display: false }, ticks: { padding: 8, maxTicksLimit: 5, callback: formats.pesoAxis } },
                    },
                },
            };

        case 'status':
            return {
                type: 'doughnut',
                data: {
                    labels: spec.labels,
                    datasets: [{
                        data: spec.values,
                        backgroundColor: spec.colors,
                        borderColor: tokens.surface,
                        borderWidth: 2,
                        hoverOffset: 4,
                    }],
                },
                options: {
                    cutout: '68%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...tooltip('count'), callbacks: { label: (ctx) => `${ctx.label}: ${ctx.parsed}` } },
                    },
                },
            };

        case 'top':
            return {
                type: 'bar',
                data: {
                    labels: spec.labels,
                    datasets: [{
                        data: spec.values,
                        backgroundColor: tokens.bar,
                        hoverBackgroundColor: '#76676b',
                        borderRadius: { topRight: 4, bottomRight: 4 },
                        borderSkipped: 'left',
                        maxBarThickness: 22,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    plugins: { legend: { display: false }, tooltip: { ...tooltip('days'), callbacks: { label: (ctx) => formats.days(ctx.parsed.x) } } },
                    scales: {
                        x: { beginAtZero: true, grid, border: { display: false }, ticks: { padding: 8, precision: 0, maxTicksLimit: 5 } },
                        y: { ...quietAxis, ticks: { color: tokens.text, padding: 8 } },
                    },
                },
            };

        case 'utilisation':
            return {
                type: 'line',
                data: {
                    labels: spec.labels,
                    datasets: [{
                        data: spec.values,
                        borderColor: tokens.red,
                        borderWidth: 2,
                        backgroundColor: 'rgba(224, 36, 47, 0.10)',
                        fill: 'origin',
                        tension: 0.25,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: tokens.red,
                        pointHoverBorderColor: tokens.surface,
                        pointHoverBorderWidth: 2,
                    }],
                },
                options: {
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: tooltip('percent') },
                    scales: {
                        x: { ...quietAxis, ticks: { padding: 8, maxTicksLimit: 6, maxRotation: 0 } },
                        y: { min: 0, max: 100, grid, border: { display: false }, ticks: { padding: 8, stepSize: 25, callback: formats.percent } },
                    },
                },
            };

        default:
            throw new Error(`Unknown chart type: ${spec.type}`);
    }
}

export default (spec) => ({
    chart: null,

    init() {
        this.chart = new Chart(this.$refs.canvas, build(spec));
    },

    destroy() {
        this.chart?.destroy();
    },
});

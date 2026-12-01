import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    LinearScale,
    Tooltip,
} from 'chart.js';
import { formatRupiah } from './format-rupiah.js';

// Impor komponen Chart.js secara selektif agar tree-shaking Vite tetap bekerja (SKILL.md Bagian 2).
Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

function readPaletteTokens() {
    const css = getComputedStyle(document.documentElement);
    const token = (name) => css.getPropertyValue(name).trim();

    return {
        primary: token('--wulita-primary'),
        primaryHover: token('--wulita-primary-hover'),
        border: token('--wulita-border'),
        textSecondary: token('--wulita-text-secondary'),
        dark: token('--wulita-dark'),
        surface: token('--wulita-surface'),
        fontSans: token('--font-sans') || 'Poppins, sans-serif',
    };
}

function parseJsonList(rawValue) {
    try {
        const parsed = JSON.parse(rawValue || '[]');

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function buildScalesConfig(palette, hasPositiveValues) {
    const tickFont = { family: palette.fontSans, size: 12 };

    return {
        x: {
            grid: { display: false },
            border: { color: palette.border },
            ticks: { color: palette.textSecondary, font: tickFont },
        },
        y: {
            beginAtZero: true,
            // Cegah rentang 0..1 bawaan Chart.js saat semua omzet nol agar label tidak membulat jadi "Rp1".
            suggestedMax: hasPositiveValues ? undefined : 100000,
            grid: { color: palette.border },
            border: { color: palette.border },
            ticks: {
                color: palette.textSecondary,
                font: tickFont,
                precision: 0,
                stepSize: hasPositiveValues ? undefined : 25000,
                callback: (value) => formatRupiah(value),
            },
        },
    };
}

function buildChartOptions(palette, fullLabels, animationDuration, hasPositiveValues) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: animationDuration },
        plugins: {
            tooltip: {
                backgroundColor: palette.dark,
                titleColor: palette.surface,
                bodyColor: palette.surface,
                displayColors: false,
                callbacks: {
                    title: (items) => fullLabels[items[0]?.dataIndex] ?? items[0]?.label ?? '',
                    label: (item) => 'Omzet: ' + formatRupiah(item.raw),
                },
            },
        },
        scales: buildScalesConfig(palette, hasPositiveValues),
    };
}

function mountRevenueChart(canvas) {
    const existing = Chart.getChart(canvas);
    if (existing) {
        existing.destroy();
    }

    const palette = readPaletteTokens();
    const labels = parseJsonList(canvas.dataset.labels);
    const fullLabels = parseJsonList(canvas.dataset.fullLabels);
    const values = parseJsonList(canvas.dataset.values).map((item) => Number(item) || 0);
    const hasPositiveValues = values.some((value) => value > 0);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Omzet Harian',
                data: values,
                backgroundColor: palette.primary,
                hoverBackgroundColor: palette.primaryHover,
                borderRadius: 6,
                maxBarThickness: 48,
            }],
        },
        options: buildChartOptions(palette, fullLabels, reducedMotion ? 0 : 200, hasPositiveValues),
    });
}

function bootDashboardCharts() {
    document.querySelectorAll('canvas[data-dashboard-revenue-chart]').forEach(mountRevenueChart);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootDashboardCharts);
} else {
    bootDashboardCharts();
}

document.addEventListener('livewire:navigated', bootDashboardCharts);

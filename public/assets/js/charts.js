(() => {
    const palette = {
        blue: ['#2563eb', '#60a5fa'], green: ['#15803d', '#4ade80'],
        earth: ['#b97539', '#fdba74'], violet: ['#7c3aed', '#c084fc'],
    };
    const format = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const charts = new Map();
    const draw = () => {
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        const style = getComputedStyle(document.documentElement);
        const text = style.getPropertyValue('--bs-secondary-color').trim();
        const line = style.getPropertyValue('--bs-border-color').trim();
        document.querySelectorAll('[data-chart]').forEach((container) => {
            charts.get(container)?.destroy();
            const { labels, series, unit } = JSON.parse(container.dataset.chart);
            const datasets = series.map((item) => {
                const color = palette[item.color][dark ? 1 : 0];
                return {
                    type: item.type,
                    label: item.label,
                    data: item.values.map((value) => value === null ? null : Number(value)),
                    borderColor: color,
                    backgroundColor: item.type === 'bar' ? color + '9a' : color + '19',
                    borderWidth: item.type === 'bar' ? 0 : 2,
                    borderRadius: 4,
                    fill: item.type === 'line',
                    pointRadius: labels.length > 35 ? 0 : 2,
                    pointHoverRadius: 5,
                    maxBarThickness: 55,
                    tension: 0.22,
                };
            });
            const withUnit = (value) => unit === 'Rp' ? 'Rp ' + format.format(value)
                : format.format(value) + (unit === '%' ? '%' : ' ' + unit);
            charts.set(container, new Chart(container.querySelector('canvas'), {
                type: series[0].type,
                data: { labels, datasets },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: series.length > 1, labels: { color: text, boxWidth: 9, usePointStyle: true } },
                        tooltip: { callbacks: { label: (item) => item.dataset.label + ' · ' + withUnit(item.parsed.y) } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: text, autoSkip: true, maxTicksLimit: 7, maxRotation: 0 } },
                        y: { beginAtZero: true, grid: { color: line }, ticks: { color: text, maxTicksLimit: 5, callback: withUnit } },
                    },
                },
            }));
        });
    };
    document.addEventListener('DOMContentLoaded', draw);
    document.addEventListener('farmtech-theme', draw);
})();

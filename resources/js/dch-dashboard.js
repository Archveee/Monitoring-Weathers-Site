export default (config) => {
    return {
        month: Number(config.initial.filter.month),
        year: Number(config.initial.filter.year),
        initialMonth: Number(config.initial.filter.month),
        initialYear: Number(config.initial.filter.year),
        endpoint: config.endpoint,
        exportEndpoint: config.exportEndpoint,
        payload: config.initial,
        tables: config.tables,
        activeTable: 'suhu',
        loading: false,
        errorMessage: '',
        charts: {},
        themeObserver: null,

        get exportUrl() {
            const url = new URL(this.exportEndpoint, window.location.origin);
            url.searchParams.set('month', this.month);
            url.searchParams.set('year', this.year);
            return url.toString();
        },

        init() {
            this.$nextTick(() => {
                this.renderCharts();
            });

            this.themeObserver = new MutationObserver(() => {
                this.updateChartsTheme();
            });

            this.themeObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
        },

        async applyFilters() {
            if (this.loading) return;
            this.errorMessage = '';

            if (!Number.isInteger(Number(this.month)) || Number(this.month) < 1 || Number(this.month) > 12) {
                this.errorMessage = 'Bulan tidak valid.';
                return;
            }

            if (!Number.isInteger(Number(this.year)) || Number(this.year) < 1900 || Number(this.year) > 2100) {
                this.errorMessage = 'Tahun tidak valid.';
                return;
            }

            this.loading = true;

            try {
                const url = new URL(this.endpoint, window.location.origin);
                url.searchParams.set('month', this.month);
                url.searchParams.set('year', this.year);

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Gagal mengambil data. HTTP ${response.status}`);
                }

                this.payload = await response.json();
                window.history.replaceState({}, '', url.pathname + url.search);

                this.$nextTick(() => {
                    this.renderCharts();
                });
            } catch (error) {
                console.error(error);
                this.errorMessage = 'Data gagal diperbarui. Periksa koneksi dan coba kembali.';
            } finally {
                this.loading = false;
            }
        },

        async resetFilters() {
            this.month = this.initialMonth;
            this.year = this.initialYear;
            await this.applyFilters();
        },

        printPage() {
            window.print();
        },

        readPath(object, path) {
            if (!object || !path) return null;
            return path.split('.').reduce((current, key) => {
                if (current === null || current === undefined) return null;
                return current[key];
            }, object);
        },

        formatNumber(value, decimals = 1) {
            if (value === null || value === undefined || value === '') return '—';
            const number = Number(value);
            if (!Number.isFinite(number)) return '—';

            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            }).format(number);
        },

        formatMetric(value, decimals = 1, suffix = '') {
            if (value === null || value === undefined) return '—';
            return `${this.formatNumber(value, decimals)} ${suffix}`.trim();
        },

        formatCell(value, column) {
            if (value === null || value === undefined || value === '') return '—';
            if (column.type === 'text') return String(value);

            return this.formatNumber(value, column.decimals ?? 1) + (column.suffix ?? '');
        },

        chartPalette() {
            const dark = document.documentElement.classList.contains('dark');

            return {
                dark,
                text: dark ? '#cbd5e1' : '#475569',
                grid: dark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(148, 163, 184, 0.24)',
                tooltipBackground: dark ? '#0f172a' : '#ffffff',
                tooltipText: dark ? '#f1f5f9' : '#0f172a',
                tooltipBorder: dark ? '#334155' : '#e2e8f0',
            };
        },

        baseChartOptions(unit = '') {
            const palette = this.chartPalette();

            return {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            color: palette.text,
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 18,
                            font: { size: 11 },
                        },
                    },
                    tooltip: {
                        backgroundColor: palette.tooltipBackground,
                        titleColor: palette.tooltipText,
                        bodyColor: palette.tooltipText,
                        borderColor: palette.tooltipBorder,
                        borderWidth: 1,
                        padding: 12,
                        displayColors: true,
                    },
                },
                scales: {
                    x: {
                        grid: { color: palette.grid },
                        ticks: {
                            color: palette.text,
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12,
                        },
                        border: { color: palette.grid },
                    },
                    y: {
                        grid: { color: palette.grid },
                        ticks: {
                            color: palette.text,
                            callback(value) {
                                return `${value}${unit ? ' ' + unit : ''}`;
                            },
                        },
                        border: { color: palette.grid },
                    },
                },
            };
        },

        destroyCharts() {
            Object.values(this.charts).forEach((chart) => {
                if (chart) chart.destroy();
            });
            this.charts = {};
        },

        createChart(canvasId, type, datasets, unit, extraOptions = {}) {
            const canvas = document.getElementById(canvasId);
            if (!canvas || !window.Chart) return;

            const base = this.baseChartOptions(unit);
            const mergedPlugins = {
                ...base.plugins,
                ...(extraOptions.plugins ?? {}),
                tooltip: {
                    ...base.plugins.tooltip,
                    ...(extraOptions.plugins?.tooltip ?? {}),
                },
            };

            const chart = new window.Chart(canvas, {
                type,
                data: {
                    labels: this.payload.days.map((row) => row.day),
                    datasets,
                },
                options: {
                    ...base,
                    ...extraOptions,
                    plugins: mergedPlugins,
                },
            });

            this.charts[canvasId] = chart;
        },

        renderCharts() {
            if (!window.Chart) return;
            this.destroyCharts();

            const days = this.payload.days ?? [];
            if (days.length === 0) return;

            this.createChart('dch-chart-temperature', 'line', [
                {
                    label: 'Suhu rata-rata',
                    data: days.map((row) => row.suhu.average),
                    borderColor: '#0ea5e9',
                    backgroundColor: 'rgba(14, 165, 233, 0.12)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
            ], '°C');

            this.createChart('dch-chart-rh', 'line', [
                {
                    label: 'RH rata-rata',
                    data: days.map((row) => row.rh.average),
                    borderColor: '#06b6d4',
                    backgroundColor: 'rgba(6, 182, 212, 0.12)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
            ], '%');

            this.createChart('dch-chart-pressure', 'line', [
                {
                    label: 'QFF',
                    data: days.map((row) => row.pressure.qff_average),
                    borderColor: '#0ea5e9',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
                {
                    label: 'QFE',
                    data: days.map((row) => row.pressure.qfe_average),
                    borderColor: '#f59e0b',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
            ], 'mb');

            this.createChart(
                'dch-chart-wind',
                'line',
                [
                    {
                        label: 'Kecepatan rata-rata',
                        data: days.map((row) => row.wind.average),
                        borderColor: '#10b981',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                        spanGaps: false,
                    },
                    {
                        label: 'Kecepatan maksimum',
                        data: days.map((row) => row.wind.maximum),
                        borderColor: '#f97316',
                        borderDash: [5, 4],
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                        spanGaps: false,
                    },
                ],
                'ff',
                {
                    plugins: {
                        tooltip: {
                            callbacks: {
                                afterBody: (items) => {
                                    if (!items.length) return '';
                                    const index = items[0].dataIndex;
                                    const direction = days[index]?.wind?.dominant_direction;
                                    return direction === null || direction === undefined
                                        ? 'Arah dominan: —'
                                        : `Arah dominan: ${direction}°`;
                                },
                            },
                        },
                    },
                }
            );

            this.createChart('dch-chart-txtn', 'line', [
                {
                    label: 'TX',
                    data: days.map((row) => row.tx_tn.tx),
                    borderColor: '#ef4444',
                    tension: 0.2,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
                {
                    label: 'TN',
                    data: days.map((row) => row.tx_tn.tn),
                    borderColor: '#3b82f6',
                    tension: 0.2,
                    borderWidth: 2,
                    pointRadius: 2,
                    spanGaps: false,
                },
            ], '°C');

            this.createChart('dch-chart-rain', 'bar', [
                {
                    label: 'Curah hujan',
                    data: days.map((row) => row.rain.rr),
                    backgroundColor: 'rgba(14, 165, 233, 0.65)',
                    hoverBackgroundColor: '#0284c7',
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 22,
                },
            ], 'mm');
        },

        updateChartsTheme() {
            const palette = this.chartPalette();

            Object.values(this.charts).forEach((chart) => {
                if (!chart) return;

                Object.values(chart.options.scales ?? {}).forEach((scale) => {
                    if (scale.ticks) scale.ticks.color = palette.text;
                    if (scale.grid) scale.grid.color = palette.grid;
                    if (scale.border) scale.border.color = palette.grid;
                });

                if (chart.options.plugins.legend?.labels) {
                    chart.options.plugins.legend.labels.color = palette.text;
                }

                if (chart.options.plugins.tooltip) {
                    chart.options.plugins.tooltip.backgroundColor = palette.tooltipBackground;
                    chart.options.plugins.tooltip.titleColor = palette.tooltipText;
                    chart.options.plugins.tooltip.bodyColor = palette.tooltipText;
                    chart.options.plugins.tooltip.borderColor = palette.tooltipBorder;
                }

                chart.update('none');
            });
        },
    };
};
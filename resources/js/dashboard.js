/* Series colours pass the colour-vision and contrast checks on a white surface. */
const TEAL = '#0d9488';
const ORANGE = '#eb6834';
const GRID = '#e2e8f0';

const charts = {};

const chartDefaults = (Chart) => {
    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.color = '#64748b';
};

export default (config) => ({
    preset: '30d',
    from: '',
    to: '',
    branch: '',
    topBy: 'revenue',
    data: null,
    loading: true,
    error: '',
    days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],

    init() {
        this.load();
    },

    money(value) {
        return `${config.currency} ${Number(value ?? 0).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    },

    trend(change, better) {
        return !change || !better ? '' : change * better > 0 ? 'badge-green' : 'badge-red';
    },

    async load() {
        if (this.preset === 'custom' && !(this.from && this.to)) {
            return;
        }

        this.loading = true;
        this.error = '';
        const params = new URLSearchParams({ preset: this.preset, branch_id: this.branch });

        if (this.preset === 'custom') {
            params.set('from', this.from);
            params.set('to', this.to);
        }

        try {
            const response = await fetch(`${config.url}?${params}`, { headers: { Accept: 'application/json' } });
            const body = await response.json();

            if (!response.ok) {
                throw new Error(body.message);
            }

            this.data = body;
            const { default: Chart } = await import('chart.js/auto');
            chartDefaults(Chart);
            this.$nextTick(() => this.draw(Chart));
        } catch (error) {
            this.error = error.message || 'Could not load the figures.';
        } finally {
            this.loading = false;
        }
    },

    draw(Chart) {
        const series = (label, color, values, extra = {}) => ({ label, data: values, borderColor: color, backgroundColor: color, ...extra });
        const line = { borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: 0.2 };
        const bar = { borderWidth: 0, borderRadius: 4, maxBarThickness: 28 };

        const render = (name, type, labels, datasets, horizontal = false) => {
            charts[name]?.destroy();
            const value = { beginAtZero: true, grid: { color: GRID } };
            const category = { grid: { display: false }, ticks: { maxTicksLimit: horizontal ? 20 : 12 } };

            charts[name] = new Chart(this.$refs[name], {
                type,
                data: { labels, datasets },
                options: {
                    indexAxis: horizontal ? 'y' : 'x',
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
                    scales: { x: horizontal ? value : category, y: horizontal ? category : value },
                    plugins: {
                        legend: { display: datasets.length > 1, labels: { usePointStyle: true, boxHeight: 8 } },
                        tooltip: { callbacks: { label: (item) => `${item.dataset.label}: ${this.money(item.raw)}` } },
                    },
                },
            });
        };

        const pair = (rows, extra) => [
            series('Revenue', TEAL, rows.map((row) => row.revenue), extra),
            series('Profit', ORANGE, rows.map((row) => row.profit), extra),
        ];
        const { daily, monthly, categories, payments, branches } = this.data;

        render('daily', 'line', daily.map((row) => row.date), pair(daily, line));
        render('monthly', 'bar', monthly.map((row) => row.month), pair(monthly, bar));
        render('categories', 'bar', categories.map((row) => row.category), [series('Revenue', TEAL, categories.map((row) => row.revenue), bar)], true);
        render('payments', 'bar', payments.map((row) => row.method.replace('_', ' ')), [series('Amount', TEAL, payments.map((row) => row.amount), bar)], true);
        render('branches', 'bar', branches.map((row) => row.branch), pair(branches, bar));
    },

    hours() {
        const hours = (this.data?.heatmap ?? []).map((cell) => cell.hour);
        const first = Math.min(8, ...hours);
        const last = Math.max(18, ...hours);

        return Array.from({ length: last - first + 1 }, (_, index) => first + index);
    },

    cell(day, hour) {
        return this.data?.heatmap.find((item) => item.weekday === day && item.hour === hour);
    },

    /* One hue, light to dark. */
    shade(day, hour) {
        const max = Math.max(1, ...this.data.heatmap.map((item) => item.transactions));
        const value = this.cell(day, hour)?.transactions ?? 0;

        return value ? `background-color: rgb(13 148 136 / ${0.15 + (0.85 * value) / max})` : 'background-color: #f1f5f9';
    },

    describe(day, hour) {
        const cell = this.cell(day, hour);

        return `${this.days[day]} ${hour}:00 – ${cell ? `${cell.transactions} sales, ${this.money(cell.revenue)}` : 'no sales'}`;
    },
});

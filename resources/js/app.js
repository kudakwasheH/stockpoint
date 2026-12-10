import Alpine from 'alpinejs';
import dashboard from './dashboard';
import pos from './pos';

Alpine.data('dashboard', dashboard);
Alpine.data('pos', pos);
Alpine.data('orderLines', (lines, costs) => ({
    lines: lines.length ? lines : [{ product_id: '', quantity: '', unit_cost: '' }],
    add() {
        this.lines.push({ product_id: '', quantity: '', unit_cost: '' });
    },
    fillCost(line) {
        line.unit_cost = costs[line.product_id] ?? '';
    },
    total() {
        return this.lines.reduce((sum, line) => sum + (Number(line.quantity) || 0) * (Number(line.unit_cost) || 0), 0).toFixed(2);
    },
}));

window.Alpine = Alpine;
Alpine.start();

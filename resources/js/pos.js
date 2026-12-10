/**
 * POS screen. All arithmetic is in integer cents and thousandths and rounds the same way
 * as SaleService, so "exact cash" matches the server to the cent. The server re-prices
 * every sale; nothing here is trusted.
 */
const toInt = (value, scale) => Math.round((Number(value) || 0) * scale);
const cents = (value) => toInt(value, 100);
const decimal = (value, places) => (value / 10 ** places).toFixed(places);
const newToken = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;

export default (config) => ({
    query: '',
    results: [],
    highlighted: 0,
    cart: [],
    customerQuery: '',
    customers: [],
    customer: null,
    paying: false,
    payments: [],
    busy: false,
    error: '',
    completed: null,
    token: newToken(),
    queue: Promise.resolve(),

    init() {
        this.$nextTick(() => this.$refs.search.focus());
    },

    money(value) {
        return `${config.currency} ${(value / 100).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    },

    async getJson(url, query) {
        const response = await fetch(`${url}?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });

        if (response.status === 401 || response.status === 419) {
            window.location.reload();
        }

        return response.ok ? response.json() : [];
    },

    async search() {
        const term = this.query.trim();
        const results = term ? await this.getJson(config.productsUrl, term) : [];

        if (term === this.query.trim()) {
            this.results = results;
            this.highlighted = 0;
        }
    },

    /** Enter adds an exact barcode/SKU match. Scans are queued so fast scanning keeps its order. */
    submitSearch() {
        const term = this.query.trim();

        if (!term) {
            return;
        }

        const chosen = this.results[this.highlighted];
        const browsing = this.highlighted > 0;
        this.query = '';
        this.results = [];

        this.queue = this.queue.then(async () => {
            const found = await this.getJson(config.productsUrl, term);

            if (found.length && found[0].exact && !browsing) {
                this.add(found[0]);
            } else if (browsing && chosen) {
                this.add(chosen);
            } else if (found.length === 1) {
                this.add(found[0]);
            } else {
                this.query = term;
                this.results = found;
                this.error = found.length ? '' : `Nothing found for "${term}".`;
            }
        }).catch(() => (this.error = 'Search failed. Check the connection.'));
    },

    move(step) {
        if (this.results.length) {
            this.highlighted = (this.highlighted + step + this.results.length) % this.results.length;
        }
    },

    add(product) {
        this.error = '';
        const line = this.cart.find((item) => item.id === product.id);

        if (line) {
            line.quantity = Number(line.quantity) + 1;
        } else {
            this.cart.push({ ...product, quantity: 1, discount: '' });
        }

        this.query = '';
        this.results = [];
        this.$refs.search.focus();
    },

    step(index, change) {
        const line = this.cart[index];
        line.quantity = Math.max(0, Number(line.quantity) + change);

        if (line.quantity === 0) {
            this.cart.splice(index, 1);
        }
    },

    price(line) {
        const gross = Math.round((cents(line.price) * toInt(line.quantity, 1000)) / 1000);
        const discount = Math.min(cents(line.discount), gross);
        const rate = cents(line.tax_rate);

        if (config.taxInclusive) {
            const total = gross - discount;

            return { gross, discount, total, tax: Math.round((total * rate) / (10000 + rate)) };
        }

        const tax = Math.round(((gross - discount) * rate) / 10000);

        return { gross, discount, total: gross - discount + tax, tax };
    },

    sum(key) {
        return this.cart.reduce((total, line) => total + this.price(line)[key], 0);
    },

    overLimit(line) {
        const { gross, discount } = this.price(line);

        return discount * 100 > gross * config.discountLimit;
    },

    async findCustomers() {
        this.customers = this.customerQuery.trim() ? await this.getJson(config.customersUrl, this.customerQuery.trim()) : [];
    },

    chooseCustomer(customer) {
        this.customer = customer;
        this.customers = [];
        this.customerQuery = '';
    },

    pay() {
        if (!this.cart.length || this.busy) {
            return;
        }

        if (this.paying) {
            this.checkout();

            return;
        }

        this.error = '';
        this.paying = true;
        this.payments = [{ method: 'cash', amount: decimal(this.sum('total'), 2), reference: '' }];
        this.$nextTick(() => this.$root.querySelector('[data-amount]')?.select());
    },

    addPayment() {
        const remaining = Math.max(0, this.sum('total') - this.paid());
        this.payments.push({ method: 'card', amount: decimal(remaining, 2), reference: '' });
    },

    paid() {
        return this.payments.reduce((total, payment) => total + cents(payment.amount), 0);
    },

    change() {
        return this.paid() - this.sum('total');
    },

    async checkout() {
        this.busy = true;
        this.error = '';

        try {
            const response = await fetch(config.checkoutUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                body: JSON.stringify({
                    token: this.token,
                    customer_id: this.customer?.id ?? null,
                    items: this.cart.map((line) => ({
                        product_id: line.id,
                        quantity: decimal(toInt(line.quantity, 1000), 3),
                        discount: decimal(cents(line.discount), 2),
                    })),
                    payments: this.payments
                        .filter((payment) => cents(payment.amount) > 0)
                        .map((payment) => ({ method: payment.method, amount: decimal(cents(payment.amount), 2), reference: payment.reference || null })),
                }),
            });
            const body = await response.json().catch(() => ({}));

            if (!response.ok) {
                this.error = body.errors ? Object.values(body.errors).flat().join(' ') : body.message || `Sale failed (${response.status}).`;

                return;
            }

            this.completed = body;
            this.paying = false;
            this.$nextTick(() => this.$refs.newSale.focus());
        } catch {
            /* The same token is reused on retry, so a sale that did reach the server is not repeated. */
            this.error = 'No response from the server. Press Complete sale to try again.';
        } finally {
            this.busy = false;
        }
    },

    newSale() {
        Object.assign(this, { cart: [], payments: [], customer: null, completed: null, error: '', query: '', results: [], token: newToken() });
        this.$nextTick(() => this.$refs.search.focus());
    },

    shortcuts(event) {
        if (event.key === 'F2') {
            event.preventDefault();
            this.paying = false;
            this.$refs.search.focus();
        } else if (event.key === 'F9') {
            event.preventDefault();

            if (!this.completed) {
                this.pay();
            }
        } else if (event.key === 'Escape') {
            if (this.completed) {
                this.newSale();
            } else {
                this.paying = false;
                this.results = [];
                this.$refs.search.focus();
            }
        }
    },
});

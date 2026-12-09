/**
 * New reservation / walk-in form: customer search, motorcycle choice, live price and availability hints.
 * The server re-checks every rule; this only helps staff avoid a refused booking.
 */
const DAY = 86_400_000;

const peso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

export default (config) => ({
    walkIn: config.walkIn,
    today: config.today,
    customerSearchUrl: config.customerSearchUrl,
    motorcycles: config.motorcycles,
    booked: config.booked,
    maxDays: config.maxDays,

    mode: config.old.mode || 'existing',
    customer: config.selectedCustomer ?? null,
    query: '',
    matches: [],
    searching: false,
    listOpen: false,
    highlighted: 0,
    pending: null,
    newExpiry: config.old.newExpiry || '',

    motorcycleId: config.old.motorcycleId ? Number(config.old.motorcycleId) : null,
    start: config.walkIn ? config.today : config.old.start || '',
    end: config.old.end || '',

    init() {
        if (this.customer) {
            this.query = this.customer.name;
        }
    },

    // Customer

    get customerId() {
        return this.customer?.id ?? null;
    },

    /**
     * Ask the server for matches. Older requests are cancelled so a slow response never overwrites a newer one.
     */
    async search() {
        this.openList();
        const q = this.query.trim();

        this.pending?.abort();
        if (q === '') {
            this.matches = [];
            this.searching = false;
            return;
        }

        const controller = new AbortController();
        this.pending = controller;
        this.searching = true;

        try {
            const url = `${this.customerSearchUrl}?q=${encodeURIComponent(q)}`;
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) {
                throw new Error(`Search failed (${response.status})`);
            }
            this.matches = (await response.json()).data;
            this.highlighted = 0;
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.matches = [];
            }
        } finally {
            if (this.pending === controller) {
                this.searching = false;
            }
        }
    },

    openList() {
        this.listOpen = true;
        this.highlighted = 0;
    },

    move(step) {
        if (!this.listOpen) {
            this.openList();
            return;
        }
        const count = this.matches.length;
        if (count > 0) {
            this.highlighted = (this.highlighted + step + count) % count;
        }
    },

    choose(customer) {
        if (!customer) {
            return;
        }
        this.customer = customer;
        this.query = customer.name;
        this.listOpen = false;
    },

    clearCustomer() {
        this.customer = null;
        this.query = '';
        this.matches = [];
        this.$nextTick(() => this.$refs.customerSearch?.focus());
    },

    // Motorcycle and dates

    get motorcycle() {
        return this.motorcycles.find((m) => m.id === this.motorcycleId) ?? null;
    },

    get days() {
        if (!this.start || !this.end || this.end < this.start) {
            return 0;
        }
        return Math.round((Date.parse(this.end) - Date.parse(this.start)) / DAY) + 1;
    },

    get total() {
        return this.motorcycle ? this.days * this.motorcycle.rate : 0;
    },

    bookedFor(id) {
        return this.booked[id] ?? [];
    },

    get conflicts() {
        if (!this.motorcycle || !this.start || !this.end) {
            return [];
        }
        return this.bookedFor(this.motorcycle.id).filter((r) => this.start <= r.end && this.end >= r.start);
    },

    get dateProblem() {
        if (!this.start || !this.end) {
            return null;
        }
        if (this.start < this.today) {
            return 'The start date cannot be in the past.';
        }
        if (this.end < this.start) {
            return 'The return date must be on or after the start date.';
        }
        if (this.days > this.maxDays) {
            return `A reservation can be at most ${this.maxDays} days. This one is ${this.days}.`;
        }
        return null;
    },

    get licenceExpiry() {
        return this.mode === 'new' ? this.newExpiry : this.customer?.expiry ?? '';
    },

    get licenceProblem() {
        if (!this.licenceExpiry || !this.end || this.licenceExpiry >= this.end) {
            return null;
        }
        return this.licenceExpiry < this.today
            ? 'This licence has expired. The motorcycle cannot be checked out until the licence is renewed.'
            : 'This licence expires before the return date. Check-out will be refused unless the licence is renewed or the rental is shortened.';
    },

    peso(amount) {
        return peso.format(amount);
    },
});

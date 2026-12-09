/**
 * Public booking form on a motorcycle page: pick dates on the calendar or in the inputs,
 * see the price, and get warned about booked dates before sending. The server re-checks everything.
 */
const DAY = 86_400_000;

const peso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

export default (config) => ({
    rate: config.rate,
    booked: config.booked,
    today: config.today,
    maxDays: config.maxDays,
    start: config.old.start || '',
    end: config.old.end || '',

    get days() {
        if (!this.start || !this.end || this.end < this.start) {
            return 0;
        }
        return Math.round((Date.parse(this.end) - Date.parse(this.start)) / DAY) + 1;
    },

    get total() {
        return this.days * this.rate;
    },

    get clash() {
        return this.days > 0 && this.booked.some((r) => this.start <= r.end && this.end >= r.start);
    },

    get tooLong() {
        return this.days > this.maxDays;
    },

    isBooked(date) {
        return this.booked.some((r) => date >= r.start && date <= r.end);
    },

    isSelected(date) {
        if (!this.start) {
            return false;
        }
        return date === this.start || (this.end && date >= this.start && date <= this.end);
    },

    /**
     * Calendar click: the first click sets the pick-up day, the second the return day.
     */
    pick(date) {
        if (this.isBooked(date) || date < this.today) {
            return;
        }
        if (!this.start || this.end || date < this.start) {
            this.start = date;
            this.end = '';
        } else {
            this.end = date;
        }
    },

    peso(amount) {
        return peso.format(amount);
    },
});

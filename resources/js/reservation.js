import {createApp} from 'vue/dist/vue.esm-bundler';

/**
 * Configuration rendered by the server:
 * {
 *   configured: bool,
 *   days: {'2026-12-28': {open: '10:00', close: '14:00', closed: null, period: 'Vorlesungszeit'}, ...},
 *   weekdays: {1: 'Mo', ...},
 *   slotMinutes: 15,
 *   messages: {...}
 * }
 * The opening hours per day are calculated by the server (standard hours, periods and closed days).
 */
const CONFIG = window.RESERVATION_CONFIG ?? {configured: false, days: {}, weekdays: {}, slotMinutes: 15, messages: {}};
const SLOT_MINUTES = CONFIG.slotMinutes ?? 15;

const pad = (n) => String(n).padStart(2, '0');
const toMinutes = (time) => {
    const [h, m] = time.split(':').map(Number);
    return h * 60 + m;
};
const fromMinutes = (minutes) => `${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}`;
const parseDate = (dateStr) => {
    const [y, m, d] = dateStr.split('-').map(Number);
    return new Date(y, m - 1, d);
};
const formatDate = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const isoWeekday = (dateStr) => {
    const day = parseDate(dateStr).getDay();
    return day === 0 ? 7 : day;
};
const today = () => formatDate(new Date());
const addDays = (dateStr, days) => {
    const date = parseDate(dateStr);
    date.setDate(date.getDate() + days);
    return formatDate(date);
};

/** Opening hours of a given day or null, if closed (or too far in the future). */
const hoursFor = (dateStr) => {
    const day = dateStr ? CONFIG.days[dateStr] : null;
    return day && day.open ? day : null;
};

/** Reason, why a day is closed (e.g. a holiday), if any. */
const closedReason = (dateStr) => (dateStr && CONFIG.days[dateStr]?.closed) || null;

/** Selectable time slots of a given day. */
const slotsFor = (dateStr) => {
    const hours = hoursFor(dateStr);
    if (hours === null) {
        return [];
    }

    const slots = [];
    for (let minutes = toMinutes(hours.open); minutes <= toMinutes(hours.close); minutes += SLOT_MINUTES) {
        slots.push(fromMinutes(minutes));
    }

    return slots;
};

/** The next day (at or after the given one), which is open. */
const nextOpenDate = (dateStr) => {
    for (let i = 0; i <= 60; i++) {
        const candidate = addDays(dateStr, i);
        if (hoursFor(candidate) !== null) {
            return candidate;
        }
    }

    return null;
};

/** The next selectable slot in the future: [date, time] */
const nextFreeSlot = () => {
    const now = new Date();
    const nowTime = fromMinutes(now.getHours() * 60 + now.getMinutes());

    for (let i = 0; i <= 60; i++) {
        const date = addDays(today(), i);
        const slots = slotsFor(date).filter(slot => i > 0 || slot > nowTime);
        if (slots.length > 0) {
            return [date, slots[0]];
        }
    }

    return [today(), ''];
};

const app = createApp({
    data() {
        return {
            loading: false,
            saving: false,
            fromDate: '',
            fromTime: '',
            toDate: '',
            toTime: '',
            valid: false,
            items: [],
            error: false,
            errorMessage: '',
            notice: null,
            organisationId: '0',
            organisationLocked: false,
            configured: CONFIG.configured,
        }
    },
    computed: {
        today() {
            return today();
        },
        fromSlots() {
            return slotsFor(this.fromDate);
        },
        toSlots() {
            return slotsFor(this.toDate);
        },
        fromClosed() {
            return this.fromDate !== '' && hoursFor(this.fromDate) === null;
        },
        fromInPast() {
            return this.fromDate !== '' && this.fromDate < today();
        },
        nextOpenFromDate() {
            return this.fromDate ? nextOpenDate(this.fromDate) : null;
        },
        complete() {
            return this.fromDate && this.fromTime && this.toDate && this.toTime && !this.fromClosed && !this.fromInPast;
        },
    },
    methods: {
        weekdayLabel(dateStr) {
            return dateStr ? (CONFIG.weekdays[isoWeekday(dateStr)] ?? '') : '';
        },
        closedReason(dateStr) {
            return closedReason(dateStr);
        },
        hoursLabel(dateStr) {
            const hours = hoursFor(dateStr);
            return hours ? `${hours.open} - ${hours.close}` : null;
        },
        formatDisplayDate(dateStr) {
            if (!dateStr) {
                return '';
            }
            const [y, m, d] = dateStr.split('-');
            return `${this.weekdayLabel(dateStr)}, ${d}.${m}.${y}`;
        },
        applyReservation(reservation) {
            [this.fromDate, this.fromTime] = reservation.from.split('T');
            [this.toDate, this.toTime] = reservation.to.split('T');
        },
        loadItems(initial = false) {
            this.loading = true;

            return axios.get(`/reservation/itemStacks/availability`).then(result => {
                this.items = result.data.data.items;
                this.valid = result.data.data.available;
                this.organisationId = String(result.data.reservation.organisation_id ?? 0);
                this.organisationLocked = result.data.reservation.organisation_locked;

                if (initial) {
                    this.applyReservation(result.data.reservation);
                    this.normalizeInitialTimes();
                }

                this.loading = false;
            });
        },
        /**
         * A new reservation starts "now", which usually is not a selectable slot.
         * Move it to the next possible slot and save it.
         */
        normalizeInitialTimes() {
            const fromValid = this.fromDate >= today() && this.fromSlots.includes(this.fromTime);
            const toValid = this.toSlots.includes(this.toTime) && `${this.toDate}T${this.toTime}` >= `${this.fromDate}T${this.fromTime}`;
            if (fromValid && toValid) {
                return;
            }

            if (!fromValid) {
                [this.fromDate, this.fromTime] = nextFreeSlot();
            }
            this.toDate = this.fromDate;
            this.toTime = this.toSlots.includes(this.toTime) && this.toTime >= this.fromTime
                ? this.toTime
                : (this.toSlots[this.toSlots.length - 1] ?? this.fromTime);

            this.save();
        },
        onFromDateChange() {
            if (!this.fromSlots.includes(this.fromTime)) {
                this.fromTime = this.fromSlots[0] ?? '';
            }
            this.keepToAfterFrom();
            this.save();
        },
        onFromTimeChange() {
            this.keepToAfterFrom();
            this.save();
        },
        onToDateChange() {
            this.notice = null;
            if (this.toDate && hoursFor(this.toDate) === null) {
                // returns are only possible on open days: move to the next opening day
                const next = nextOpenDate(this.toDate);
                if (next) {
                    this.notice = CONFIG.messages.toClosed
                        .replace(':closed', this.formatDisplayDate(this.toDate))
                        .replace(':date', this.formatDisplayDate(next));
                    this.toDate = next;
                    this.toTime = this.toSlots[0] ?? '';
                }
            } else if (!this.toSlots.includes(this.toTime)) {
                this.toTime = this.toSlots[this.toSlots.length - 1] ?? '';
            }
            this.keepToAfterFrom();
            this.save(true);
        },
        onToTimeChange() {
            this.save(true);
        },
        jumpToNextOpenFromDate() {
            this.fromDate = this.nextOpenFromDate;
            this.onFromDateChange();
        },
        /** Ensure the end is not before the beginning. */
        keepToAfterFrom() {
            if (!this.fromDate || !this.fromTime) {
                return;
            }

            if (!this.toDate || this.toDate < this.fromDate) {
                this.toDate = this.fromDate;
                this.toTime = '';
            }

            if (this.toDate === this.fromDate && (!this.toTime || this.toTime < this.fromTime)) {
                const later = this.toSlots.filter(slot => slot >= this.fromTime);
                this.toTime = later[later.length - 1] ?? this.fromTime;
            }
        },
        save(keepNotice = false) {
            this.error = false;
            this.errorMessage = '';
            if (!keepNotice) {
                this.notice = null;
            }

            if (!this.complete) {
                return;
            }

            this.saving = true;
            axios.patch(`/reservation/interval`, {
                from: `${this.fromDate}T${this.fromTime}`,
                to: `${this.toDate}T${this.toTime}`,
            }).then(result => {
                this.applyReservation(result.data);
                if (result.data.notice) {
                    this.notice = result.data.notice;
                }
            }).catch(error => {
                this.error = true;
                this.errorMessage = error.response?.data?.message;
            }).finally(() => {
                this.saving = false;
                this.loadItems();
            });
        },
        updateOrganisation() {
            axios.patch(`/reservation/organisation`, {
                organisation_id: this.organisationId,
            }).then(result => {
                this.organisationLocked = result.data.locked;
            });
        },
        increaseQuantity(itemMeta) {
            axios.patch(`/reservation/itemStacks/${itemMeta.reservation_item_stack_id}`, {
                quantity: itemMeta.quantity + 1
            }).then(() => this.loadItems());
        },
        decreaseQuantity(itemMeta) {
            axios.patch(`/reservation/itemStacks/${itemMeta.reservation_item_stack_id}`, {
                quantity: itemMeta.quantity - 1
            }).then(() => this.loadItems());
        }
    },
    created() {
        this.loadItems(true);
    }
});

app.mount("#reservation-app");

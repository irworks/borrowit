import {createApp} from 'vue/dist/vue.esm-bundler';

const app = createApp({
    components: {
    },
    data() {
        return {
            loading: false,
            from: null,
            to: null,
            valid: false,
            items: [],
            error: false,
            errorMessage: '',
            fromError: false,
            fromErrorMessage: '',
            notice: null,
        }
    },
    watch: {

    },
    methods: {
        loadItems() {
            this.loading = true;

            axios.get(`/reservation/itemStacks/availability`).then(result => {
                this.items = result.data.data.items;
                this.valid = result.data.data.available;

                this.from = result.data.reservation.from;
                this.to = result.data.reservation.to;

                this.loading = false;
            });
        },
        updateTimes() {
            this.loading = true;
            this.error = false;
            this.errorMessage = '';
            this.fromError = false;
            this.fromErrorMessage = '';
            this.notice = null;

            axios.patch(`/reservation/interval`, {
                from: this.from,
                to: this.to,
            }).then(result => {
                this.notice = result.data.notice;
            }).catch(error => {
                const errors = error.response?.data?.errors ?? {};
                if (errors.from) {
                    this.fromError = true;
                    this.fromErrorMessage = errors.from[0];
                } else {
                    this.error = true;
                    this.errorMessage = error.response?.data?.message;
                }
            }).finally(() => {
                this.loadItems();
            })
        },
        increaseQuantity(itemMeta) {
            axios.patch(`/reservation/itemStacks/${itemMeta.reservation_item_stack_id}`, {
                quantity: itemMeta.quantity + 1
            }).then(result => {
                this.loadItems();
            }).catch(error => {

            });
        },
        decreaseQuantity(itemMeta) {
            axios.patch(`/reservation/itemStacks/${itemMeta.reservation_item_stack_id}`, {
                quantity: itemMeta.quantity - 1
            }).then(result => {
                this.loadItems();
            }).catch(error => {

            });
        }
    },
    computed: {
        currentSlots() {
        },
    },
    created() {
        this.loadItems();
    }
});

app.mount("#reservation-app");

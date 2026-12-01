import Alpine from 'alpinejs';

import { trans } from './i18n';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

Alpine.data('receiveCheck', (config = {}) => ({
    items: (config.items ?? []).map((item) => ({
        ...item,
        issued: number(item.issued),
        received: number(item.received ?? item.issued),
        reason: item.reason ?? 'short_shipped',
    })),
    action: config.action ?? null,
    method: String(config.method ?? 'post').toLowerCase(),
    redirect: config.redirect ?? null,
    readonly: Boolean(config.readonly),
    loading: false,
    message: '',

    get totalIssued() {
        return this.items.reduce((total, item) => total + item.issued, 0);
    },

    get totalReceived() {
        return this.items.reduce((total, item) => total + number(item.received), 0);
    },

    get totalShortage() {
        return Math.max(0, this.totalIssued - this.totalReceived);
    },

    get hasShortage() {
        return this.totalShortage > 0;
    },

    get canSubmit() {
        return !this.readonly && !this.loading && this.items.every((item) => {
            const received = number(item.received);

            return received >= 0 && received <= item.issued && (item.issued - received <= 0 || item.reason !== '');
        });
    },

    shortage(item) {
        return Math.max(0, number(item.issued) - number(item.received));
    },

    fmt(value) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 }).format(number(value));
    },

    submit() {
        if (this.loading) {
            return;
        }

        this.message = '';

        const invalid = this.items.find((item) => {
            const received = number(item.received);

            return received < 0 || received > item.issued;
        });

        if (invalid) {
            this.message = trans('js.receive.invalid_qty', { drug: invalid.drug });

            return;
        }

        if (this.items.some((item) => this.shortage(item) > 0 && (item.reason ?? '') === '')) {
            this.message = trans('js.receive.reason_required');

            return;
        }

        if (this.action === null || this.action === '') {
            this.$dispatch('toast', { type: 'info', message: trans('js.receive.demo') });

            return;
        }

        this.loading = true;

        const data = new FormData(this.$refs.form);
        let method = this.method;

        if (!['post', 'get'].includes(method)) {
            if (!data.has('_method')) {
                data.append('_method', method.toUpperCase());
            }

            method = 'post';
        }

        window.axios({ method, url: this.action, data })
            .then(({ data: payload }) => {
                this.$dispatch('toast', { type: 'success', message: trans('js.receive.saved') });
                this.$dispatch('receive-success', { data: payload?.data ?? payload });

                if (this.redirect) {
                    const createdId = payload?.data?.id ?? payload?.id ?? '';

                    window.location.assign(String(this.redirect).replace(':id', String(createdId)));
                }
            })
            .catch((error) => {
                const status = error.response?.status;
                this.message =
                    status === 422
                        ? error.response.data.message ?? trans('js.receive.invalid')
                        : status === 401
                          ? trans('js.receive.session_expired')
                          : error.response?.data?.message ?? trans('js.receive.failed');

                this.$dispatch('toast', { type: 'error', message: this.message });
            })
            .finally(() => {
                this.loading = false;
            });
    },
}));

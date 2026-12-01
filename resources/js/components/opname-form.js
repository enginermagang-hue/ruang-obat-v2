import Alpine from 'alpinejs';

import { trans } from './i18n';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

Alpine.data('opnameForm', (config = {}) => ({
    lines: (config.lines ?? []).map((line) => ({
        ...line,
        system: number(line.system),
        physical: number(line.physical ?? line.system),
        reason: line.reason ?? '',
    })),
    action: config.action ?? null,
    method: String(config.method ?? 'post').toLowerCase(),
    redirect: config.redirect ?? null,
    readonly: Boolean(config.readonly),
    reasonRequired: Boolean(config.reasonRequired),
    loading: false,
    message: '',

    diff(line) {
        return number(line.physical) - number(line.system);
    },

    get surplusCount() {
        return this.lines.filter((line) => this.diff(line) > 0).length;
    },

    get shortageCount() {
        return this.lines.filter((line) => this.diff(line) < 0).length;
    },

    get netDiff() {
        return this.lines.reduce((total, line) => total + this.diff(line), 0);
    },

    get canSubmit() {
        return !this.readonly && !this.loading && this.lines.every((line) => {
            const physical = number(line.physical);

            return physical >= 0 && (!this.reasonRequired || line.reason.trim() !== '');
        });
    },

    fmt(value) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 }).format(number(value));
    },

    fmtDiff(value) {
        const parsed = number(value);

        return `${parsed > 0 ? '+' : ''}${this.fmt(parsed)}`;
    },

    submit() {
        if (this.loading) {
            return;
        }

        this.message = '';

        const negative = this.lines.find((line) => number(line.physical) < 0);

        if (negative) {
            this.message = trans('js.opname.negative', { drug: negative.drug });

            return;
        }

        if (this.reasonRequired && this.lines.some((line) => line.reason.trim() === '')) {
            this.message = trans('js.opname.reason_required');

            return;
        }

        if (this.action === null || this.action === '') {
            this.$dispatch('toast', { type: 'info', message: trans('js.opname.demo') });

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
                this.$dispatch('toast', { type: 'success', message: trans('js.opname.saved') });
                this.$dispatch('opname-success', { data: payload?.data ?? payload });

                if (this.redirect) {
                    window.location.assign(this.redirect);
                }
            })
            .catch((error) => {
                const status = error.response?.status;
                this.message =
                    status === 422
                        ? error.response.data.message ?? trans('js.opname.invalid')
                        : status === 401
                          ? trans('js.opname.session_expired')
                          : error.response?.data?.message ?? trans('js.opname.failed');

                this.$dispatch('toast', { type: 'error', message: this.message });
            })
            .finally(() => {
                this.loading = false;
            });
    },
}));

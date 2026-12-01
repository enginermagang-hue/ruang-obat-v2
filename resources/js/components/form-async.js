import Alpine from 'alpinejs';

import { trans } from './i18n';
import { resetFormFieldValue, setFormFieldValue } from './preline-value';

Alpine.data('formAsync', (config = {}) => ({
    id: config.id,
    baseTitle: config.title ?? '',
    title: config.title ?? '',
    editTitle: config.editTitle ?? config.title ?? '',
    endpoint: config.endpoint ?? '',
    baseEndpoint: config.endpoint ?? '',
    endpointTemplate: config.endpointTemplate ?? null,
    rowKey: config.rowKey ?? 'id',
    method: String(config.method ?? 'post').toLowerCase(),
    baseMethod: String(config.method ?? 'post').toLowerCase(),
    editMethod: String(config.editMethod ?? 'put').toLowerCase(),
    loading: false,
    errors: {},
    message: '',

    open(reset = true) {
        this.title = this.baseTitle;
        this.endpoint = this.baseEndpoint;
        this.method = this.baseMethod;
        this.errors = {};
        this.message = '';
        this.clearFieldErrors();

        if (reset) {
            this.$refs.form?.reset();
            this.resetSelects();
        }

        window.HSOverlay?.open(`#${this.id}`);
    },

    openFor(row) {
        this.open(false);
        this.title = this.editTitle;

        if (this.endpointTemplate) {
            this.endpoint = this.endpointTemplate.replace(':id', String(row[this.rowKey] ?? ''));
        }

        this.method = this.editMethod;
        this.fill(row);
    },

    close() {
        window.HSOverlay?.close(`#${this.id}`);
    },

    fill(row) {
        const form = this.$refs.form;

        if (!form) {
            return;
        }

        Object.entries(row).forEach(([key, value]) => {
            // Satu komponen yang gagal (mis. opsi tidak tersedia) tidak boleh
            // menghentikan pengisian field lainnya.
            try {
                setFormFieldValue(form, key, value);
            } catch (error) {
                console.warn(`[formAsync] Field "${key}" gagal diisi.`, error);
            }
        });
    },

    submit() {
        if (this.loading) {
            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const form = this.$refs.form;
        const data = new FormData(form);
        let method = this.method;

        if (!['post', 'get'].includes(method)) {
            if (!data.has('_method')) {
                data.append('_method', method.toUpperCase());
            }
            method = 'post';
        }

        window.axios({
            method,
            url: this.endpoint,
            data,
        })
            .then(({ data: payload }) => {
                const saved = payload?.data ?? payload;

                this.$dispatch('form-success', { data: saved, endpoint: this.endpoint });
                this.$dispatch('toast', {
                    type: 'success',
                    message: config.successMessage ?? trans('js.form.success'),
                });

                form.reset();
                this.resetSelects();
                this.close();
            })
            .catch((error) => {
                const status = error.response?.status;
                const payload = error.response?.data ?? {};

                if (status === 422) {
                    this.errors = payload.errors ?? {};
                    this.message = trans('js.form.invalid');
                    this.applyFieldErrors();
                } else if (status === 419) {
                    this.message = trans('js.form.session_expired');
                    this.$dispatch('toast', { type: 'error', message: this.message });
                } else {
                    this.message = payload.message ?? trans('js.form.failed');
                    this.$dispatch('toast', { type: 'error', message: this.message });
                }
            })
            .finally(() => {
                this.loading = false;
            });
    },

    resetSelects() {
        const form = this.$refs.form;

        if (!form) {
            return;
        }

        this.$nextTick(() => {
            Array.from(form.elements).forEach((element) => {
                resetFormFieldValue(element);
            });
        });
    },

    applyFieldErrors() {
        this.$nextTick(() => {
            const form = this.$refs.form;

            if (!form) {
                return;
            }

            Object.keys(this.errors).forEach((name) => {
                const field = form.elements.namedItem(name);
                const toggle = field?.closest('.hs-select')?.querySelector('button');

                if (toggle) {
                    toggle.classList.add('border-red-400', 'focus:border-red-500', 'focus:ring-red-500/25');
                }
            });
        });
    },

    clearFieldErrors() {
        const form = this.$refs.form;

        if (!form) {
            return;
        }

        form.querySelectorAll('.hs-select button.border-red-400').forEach((toggle) => {
            toggle.classList.remove('border-red-400', 'focus:border-red-500', 'focus:ring-red-500/25');
        });
    },
}));

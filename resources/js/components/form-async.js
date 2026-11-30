import Alpine from 'alpinejs';

Alpine.data('formAsync', (config = {}) => ({
    id: config.id,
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
            const field = form.elements.namedItem(key);

            if (!field) {
                return;
            }

            // Switch/checkbox bisa punya hidden + checkbox bernama sama (0/1).
            const checkboxes = Array.from(form.elements).filter(
                (element) => element.name === key && element.type === 'checkbox',
            );

            if (checkboxes.length > 0) {
                const values = Array.isArray(value) ? value.map(String) : [String(value ?? '')];
                const truthy = value === true || value === 1 || value === '1';

                checkboxes.forEach((checkbox) => {
                    checkbox.checked = values.includes(checkbox.value) || truthy;
                });

                return;
            }

            if (field.tagName === 'SELECT' && field.hasAttribute('data-hs-select')) {
                window.HSSelect?.getInstance(field, true)?.setValue(Array.isArray(value) ? value : String(value ?? ''));

                return;
            }

            field.value = value ?? '';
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
                    message: config.successMessage ?? 'Data tersimpan.',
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
                    this.message = 'Periksa kembali isian formulir.';
                    this.applyFieldErrors();
                } else if (status === 419) {
                    this.message = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                    this.$dispatch('toast', { type: 'error', message: this.message });
                } else {
                    this.message = payload.message ?? 'Data gagal disimpan. Periksa koneksi lalu coba lagi.';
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
            form.querySelectorAll('select[data-hs-select]').forEach((select) => {
                window.HSSelect?.getInstance(select, true)?.setValue('');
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

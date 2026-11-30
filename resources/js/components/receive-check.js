import Alpine from 'alpinejs';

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
            this.message = `Jumlah diterima untuk ${invalid.drug} tidak boleh melebihi SBBK atau kurang dari 0.`;

            return;
        }

        if (this.items.some((item) => this.shortage(item) > 0 && (item.reason ?? '') === '')) {
            this.message = 'Alasan selisih wajib dipilih untuk setiap baris yang kurang kirim.';

            return;
        }

        if (this.action === null || this.action === '') {
            this.$dispatch('toast', { type: 'info', message: 'Mode demo — BAST tidak dikirim.' });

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
                this.$dispatch('toast', { type: 'success', message: 'BAST penerimaan tersimpan.' });
                this.$dispatch('receive-success', { data: payload?.data ?? payload });

                if (this.redirect) {
                    window.location.assign(this.redirect);
                }
            })
            .catch((error) => {
                const status = error.response?.status;
                this.message =
                    status === 422
                        ? error.response.data.message ?? 'Periksa kembali jumlah penerimaan.'
                        : status === 401
                          ? 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.'
                          : error.response?.data?.message ?? 'BAST gagal disimpan. Periksa koneksi lalu coba lagi.';

                this.$dispatch('toast', { type: 'error', message: this.message });
            })
            .finally(() => {
                this.loading = false;
            });
    },
}));

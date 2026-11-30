import Alpine from 'alpinejs';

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
            this.message = `Jumlah fisik ${negative.drug} tidak boleh negatif.`;

            return;
        }

        if (this.reasonRequired && this.lines.some((line) => line.reason.trim() === '')) {
            this.message = 'Alasan wajib diisi untuk setiap baris opname.';

            return;
        }

        if (this.action === null || this.action === '') {
            this.$dispatch('toast', { type: 'info', message: 'Mode demo — opname tidak dikirim.' });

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
                this.$dispatch('toast', { type: 'success', message: 'Opname berhasil disimpan.' });
                this.$dispatch('opname-success', { data: payload?.data ?? payload });

                if (this.redirect) {
                    window.location.assign(this.redirect);
                }
            })
            .catch((error) => {
                const status = error.response?.status;
                this.message =
                    status === 422
                        ? error.response.data.message ?? 'Periksa kembali baris opname.'
                        : status === 401
                          ? 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.'
                          : error.response?.data?.message ?? 'Opname gagal disimpan. Periksa koneksi lalu coba lagi.';

                this.$dispatch('toast', { type: 'error', message: this.message });
            })
            .finally(() => {
                this.loading = false;
            });
    },
}));

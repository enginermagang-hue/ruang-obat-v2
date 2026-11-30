/**
 * Komponen Alpine untuk halaman login (POST /login via Axios, tanpa reload).
 */
import Alpine from 'alpinejs';

Alpine.data('loginForm', () => ({
    form: {
        email: '',
        password: '',
        remember: false,
    },

    errors: {},
    message: '',
    loading: false,
    countdown: 0,
    timer: null,

    submit() {
        if (this.loading || this.countdown > 0) {
            return;
        }

        // Sinkronkan nilai DOM → state; autofill browser tidak selalu
        // memicu event `input` yang dibaca x-model.
        this.form.email = this.$refs.email?.value ?? this.form.email;
        this.form.password = this.$refs.password?.value ?? this.form.password;

        this.loading = true;
        this.errors = {};
        this.message = '';

        window.axios
            .post('/login', this.form)
            .then(({ data }) => {
                if (data?.two_factor) {
                    window.location.assign('/two-factor-challenge');

                    return;
                }

                window.location.assign(data?.redirect ?? '/dashboard');
            })
            .catch((error) => {
                const status = error.response?.status;
                const payload = error.response?.data ?? {};

                if (status === 422) {
                    this.errors = payload.errors ?? {};

                    const unmapped = Object.keys(this.errors).some((field) => !['email', 'password'].includes(field));
                    this.message = unmapped
                        ? payload.message ?? 'Data yang dikirim belum lengkap.'
                        : '';

                    this.$nextTick(() => (this.errors.email ? this.$refs.email : this.$refs.password)?.focus());
                } else if (status === 429) {
                    const retryAfter = Number(error.response.headers?.['retry-after'] ?? 60);
                    this.startCountdown(retryAfter > 0 ? retryAfter : 60);
                    this.message = `Terlalu banyak percobaan masuk. Coba lagi dalam ${this.countdown} detik.`;
                } else if (status === 419) {
                    this.message = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                } else {
                    this.message = payload.message ?? 'Tidak dapat masuk. Periksa koneksi lalu coba lagi.';
                }
            })
            .finally(() => {
                this.loading = false;
            });
    },

    startCountdown(seconds) {
        this.countdown = seconds;

        if (this.timer !== null) {
            window.clearInterval(this.timer);
        }

        this.timer = window.setInterval(() => {
            this.countdown -= 1;

            if (this.countdown <= 0) {
                window.clearInterval(this.timer);
                this.timer = null;
                this.countdown = 0;
                this.message = '';
            }
        }, 1000);
    },

    destroy() {
        if (this.timer !== null) {
            window.clearInterval(this.timer);
        }
    },
}));

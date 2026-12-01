import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Detail model ANN: polling status training, prediksi LIVE, dan latih ulang.
 */
Alpine.data('forecastDetail', (config = {}) => ({
    showUrl: config.showUrl ?? null,
    predictUrl: config.predictUrl ?? null,
    retrainUrl: config.retrainUrl ?? null,
    facilityId: config.facilityId ?? null,
    drugId: config.drugId ?? null,
    baseUrl: config.baseUrl ?? '/prediksi',
    status: config.status ?? 'training',

    polling: null,
    loading: false,
    confirming: false,
    message: '',

    init() {
        if (this.status === 'training') {
            this.polling = window.setInterval(() => this.poll(), 5000);
        }
    },

    destroy() {
        if (this.polling !== null) {
            window.clearInterval(this.polling);
            this.polling = null;
        }
    },

    async poll() {
        if (this.showUrl === null) {
            return;
        }

        try {
            const { data } = await window.axios.get(this.showUrl);
            const status = data?.data?.status ?? this.status;

            if (status !== 'training') {
                if (this.polling !== null) {
                    window.clearInterval(this.polling);
                    this.polling = null;
                }

                window.location.reload();
            }
        } catch {
            // Diamkan; polling berikutnya mencoba lagi.
        }
    },

    ask() {
        this.message = '';
        this.confirming = !this.confirming;
    },

    async predict() {
        if (this.loading || this.predictUrl === null) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.post(this.predictUrl);

            this.$dispatch('toast', { type: 'success', message: trans('js.forecast.predicted') });
            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.forecast.predict_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    async retrain() {
        if (this.loading || this.retrainUrl === null || this.facilityId === null || this.drugId === null) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            const { data } = await window.axios.post(this.retrainUrl, {
                facility_id: this.facilityId,
                drug_id: this.drugId,
            });

            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.forecast.queued') });
            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.forecast.retrain_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));

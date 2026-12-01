import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form training ANN: pasangan fasilitas × obat + parameter lanjutan.
 */
Alpine.data('forecastForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/forecast-models',
    baseUrl: config.baseUrl ?? '/prediksi',
    facilities: config.facilities ?? [],

    facilityId: config.facilityId ?? '',
    drugId: '',
    hiddenUnits: 12,
    learningRate: 0.1,
    maxEpochs: 1000,
    splitRatio: 0.7,
    randomSeed: '',

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => this.syncFacility());
    },

    syncFacility() {
        const element = this.$refs.facilitySelect;

        if (element) {
            setSelectValue(element, this.facilityId);
        }
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            this.drugId !== '' &&
            number(this.hiddenUnits) >= 1 &&
            number(this.learningRate) > 0 &&
            number(this.maxEpochs) >= 10 &&
            number(this.splitRatio) > 0 &&
            number(this.splitRatio) < 1
        );
    },

    async submit() {
        if (!this.canSubmit) {
            this.message = trans('js.forecast.invalid');

            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const payload = {
            facility_id: this.facilityId,
            drug_id: this.drugId,
            hidden_units: Math.trunc(number(this.hiddenUnits)),
            learning_rate: number(this.learningRate),
            max_epochs: Math.trunc(number(this.maxEpochs)),
            split_ratio: number(this.splitRatio),
        };

        if (String(this.randomSeed).trim() !== '') {
            payload.random_seed = Math.trunc(number(this.randomSeed));
        }

        try {
            const { data } = await window.axios.post(this.endpoint, payload);
            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.forecast.queued') });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.forecast.history_insufficient');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.forecast.forbidden');
            } else {
                this.message = body.message ?? trans('js.forecast.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));

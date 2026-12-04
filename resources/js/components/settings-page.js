import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Halaman pengaturan pribadi: ubah kata sandi, 2FA, preferensi, dan keluarkan sesi.
 * Password & 2FA memakai endpoint Fortify (`/user/password`, `/user/two-factor-*`).
 */
Alpine.data('settingsPage', (config = {}) => ({
    notificationsUrl: config.notificationsUrl ?? '/pengaturan/notifikasi',
    appearanceUrl: config.appearanceUrl ?? '/pengaturan/tampilan',
    sessionsUrl: config.sessionsUrl ?? '/pengaturan/sesi',

    twoFactorEnabled: Boolean(config.twoFactorEnabled),
    twoFactorRequired: Boolean(config.twoFactorRequired),
    twoFactorStep: 'idle', // idle | confirm | qr | done
    confirmPassword: '',
    qrCode: '',
    manualKey: '',
    recoveryCodes: [],
    confirmationCode: '',

    notifications: {
        notify_near_ed: Boolean(config.preferences?.notify_near_ed),
        notify_in_transit: Boolean(config.preferences?.notify_in_transit),
        notify_approval: Boolean(config.preferences?.notify_approval),
        notify_email: Boolean(config.preferences?.notify_email),
    },

    appearance: {
        rows_per_page: Number(config.preferences?.rows_per_page ?? 20),
        table_density: config.preferences?.table_density ?? 'comfortable',
        reduce_motion: Boolean(config.preferences?.reduce_motion),
        content_width: config.preferences?.content_width ?? 'maxwidth',
        menu_layout: config.preferences?.menu_layout ?? 'sidebar',
    },

    password: { current_password: '', password: '', password_confirmation: '' },

    passwordErrors: {},
    passwordLoading: false,

    notificationsLoading: false,
    appearanceLoading: false,
    twoFactorLoading: false,
    sessionsLoading: false,

    savingPreferences(key) {
        return key === 'notifications' ? this.notificationsLoading : this.appearanceLoading;
    },

    async changePassword(form) {
        if (this.passwordLoading) {
            return;
        }

        this.passwordLoading = true;
        this.passwordErrors = {};

        try {
            await window.axios.put('/user/password', {
                current_password: form.elements.current_password?.value ?? '',
                password: form.elements.password?.value ?? '',
                password_confirmation: form.elements.password_confirmation?.value ?? '',
            });

            form.reset();
            this.$dispatch('toast', { type: 'success', message: trans('js.settings.password_updated') });
        } catch (error) {
            this.handlePasswordError(error);
        } finally {
            this.passwordLoading = false;
        }
    },

    handlePasswordError(error) {
        const status = error.response?.status;
        const body = error.response?.data ?? {};

        if (status === 422) {
            const bag = body.errors ?? {};
            this.passwordErrors = {
                current_password: bag.current_password,
                password: bag.password,
            };
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.password_failed') });
        } else if (status === 419) {
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.session_expired') });
        } else {
            this.$dispatch('toast', { type: 'error', message: body.message ?? trans('js.settings.password_failed') });
        }
    },

    async saveNotifications() {
        if (this.notificationsLoading) {
            return;
        }

        this.notificationsLoading = true;

        try {
            await window.axios.put(this.notificationsUrl, { ...this.notifications });
            this.$dispatch('toast', { type: 'success', message: trans('js.settings.notifications_saved') });
        } catch (error) {
            this.handlePreferenceError(error);
        } finally {
            this.notificationsLoading = false;
        }
    },

    async saveAppearance() {
        if (this.appearanceLoading) {
            return;
        }

        this.appearanceLoading = true;

        const previousContentWidth = this.appearance.content_width;
        const previousMenuLayout = this.appearance.menu_layout;

        try {
            await window.axios.put(this.appearanceUrl, {
                rows_per_page: Number(this.appearance.rows_per_page),
                table_density: this.appearance.table_density,
                reduce_motion: this.appearance.reduce_motion,
                content_width: this.appearance.content_width,
                menu_layout: this.appearance.menu_layout,
            });
            this.$dispatch('toast', { type: 'success', message: trans('js.settings.appearance_saved') });

            if (previousContentWidth !== this.appearance.content_width || previousMenuLayout !== this.appearance.menu_layout) {
                window.setTimeout(() => window.location.reload(), 500);
            }
        } catch (error) {
            this.handlePreferenceError(error);
        } finally {
            this.appearanceLoading = false;
        }
    },

    handlePreferenceError(error) {
        const status = error.response?.status;
        const body = error.response?.data ?? {};

        if (status === 419) {
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.session_expired') });

            return;
        }

        this.$dispatch('toast', { type: 'error', message: body.message ?? trans('js.settings.failed') });
    },

    async enableTwoFactor() {
        if (this.twoFactorLoading) {
            return;
        }

        this.twoFactorLoading = true;

        try {
            await this.enableTwoFactorRequest();
        } catch (error) {
            if (error.response?.status === 423) {
                this.twoFactorStep = 'confirm';
            } else {
                this.$dispatch('toast', { type: 'error', message: trans('js.settings.two_factor_failed') });
            }
        } finally {
            this.twoFactorLoading = false;
        }
    },

    async confirmPasswordAndEnable() {
        if (this.twoFactorLoading || this.confirmPassword === '') {
            return;
        }

        this.twoFactorLoading = true;

        try {
            await window.axios.post('/user/confirm-password', { password: this.confirmPassword });
            this.confirmPassword = '';
            await this.enableTwoFactorRequest();
        } catch (error) {
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.two_factor_failed') });
        } finally {
            this.twoFactorLoading = false;
        }
    },

    async enableTwoFactorRequest() {
        await window.axios.post('/user/two-factor-authentication');
        const { data } = await window.axios.get('/user/two-factor-qr-code');
        this.qrCode = data?.svg ?? '';
        this.twoFactorStep = 'qr';
    },

    async confirmTwoFactor() {
        if (this.twoFactorLoading || this.confirmationCode.length < 6) {
            return;
        }

        this.twoFactorLoading = true;

        try {
            await window.axios.post('/user/confirmed-two-factor-authentication', {
                code: this.confirmationCode,
            });

            const { data } = await window.axios.get('/user/two-factor-recovery-codes');
            this.recoveryCodes = Array.isArray(data) ? data : [];
            this.twoFactorEnabled = true;
            this.twoFactorStep = 'done';
            this.confirmationCode = '';
            this.$dispatch('toast', { type: 'success', message: trans('js.settings.two_factor_enabled') });
        } catch (error) {
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.two_factor_failed') });
        } finally {
            this.twoFactorLoading = false;
        }
    },

    async disableTwoFactor() {
        if (this.twoFactorLoading) {
            return;
        }

        this.twoFactorLoading = true;

        try {
            await window.axios.delete('/user/two-factor-authentication');
            this.twoFactorEnabled = false;
            this.twoFactorStep = 'idle';
            this.recoveryCodes = [];
            this.qrCode = '';
            this.$dispatch('toast', { type: 'success', message: trans('js.settings.two_factor_disabled') });
        } catch (error) {
            this.$dispatch('toast', { type: 'error', message: trans('js.settings.two_factor_failed') });
        } finally {
            this.twoFactorLoading = false;
        }
    },

    revokeSessions() {
        window.Alpine.$data(document.getElementById('confirm-dialog')).ask({
            title: trans('js.settings.confirm_revoke'),
            message: '',
            confirmLabel: trans('js.settings.confirm_revoke'),
            task: async () => {
                await window.axios.delete(this.sessionsUrl);
                this.$dispatch('toast', { type: 'success', message: trans('js.settings.sessions_revoked') });
            },
        });
    },
}));

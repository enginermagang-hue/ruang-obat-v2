import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Halaman profil pribadi: simpan informasi pribadi dan kelola foto profil.
 * URL endpoint dikirim dari Blade lewat `config`.
 */
Alpine.data('profilePage', (config = {}) => ({
    updateUrl: config.updateUrl ?? '/profil',
    avatarUrl: config.avatarUrl ?? '/profil/avatar',
    removeAvatarUrl: config.removeAvatarUrl ?? '/profil/avatar',
    currentAvatar: config.currentAvatar ?? null,

    saving: false,
    uploading: false,
    errors: {},
    message: '',

    get hasAvatar() {
        return typeof this.currentAvatar === 'string' && this.currentAvatar !== '';
    },

    clearError(field) {
        if (this.errors[field]) {
            const next = { ...this.errors };
            delete next[field];
            this.errors = next;
        }
    },

    async save(form) {
        if (this.saving) {
            return;
        }

        this.saving = true;
        this.errors = {};
        this.message = '';

        const payload = {
            name: form.elements.name?.value ?? '',
            email: form.elements.email?.value ?? '',
            phone: form.elements.phone?.value ?? '',
            job_title: form.elements.job_title?.value ?? '',
        };

        try {
            const { data } = await window.axios.put(this.updateUrl, payload);

            if (data?.data && typeof data.data === 'object') {
                if (form.elements.name) form.elements.name.value = data.data.name ?? payload.name;
                if (form.elements.email) form.elements.email.value = data.data.email ?? payload.email;
            }

            this.$dispatch('toast', { type: 'success', message: trans('js.profile.saved') });
        } catch (error) {
            this.handleError(error, 'js.profile.invalid', 'js.profile.failed');
        } finally {
            this.saving = false;
        }
    },

    async uploadAvatar(event) {
        const input = event.target;
        const file = input.files?.[0] ?? null;

        if (!file) {
            return;
        }

        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            this.message = trans('js.profile.image_invalid');
            this.$dispatch('toast', { type: 'error', message: this.message });
            input.value = '';

            return;
        }

        const body = new FormData();
        body.append('avatar', file);

        this.uploading = true;
        this.message = '';

        try {
            const { data } = await window.axios.post(this.avatarUrl, body);

            this.currentAvatar = data?.data?.avatar_url ?? this.currentAvatar;
            this.$dispatch('toast', { type: 'success', message: trans('js.profile.avatar_uploaded') });
        } catch (error) {
            this.handleError(error, 'js.profile.image_invalid', 'js.profile.upload_failed');
        } finally {
            this.uploading = false;
            input.value = '';
        }
    },

    async removeAvatar() {
        if (this.uploading) {
            return;
        }

        this.uploading = true;

        try {
            await window.axios.delete(this.removeAvatarUrl);
            this.currentAvatar = null;
            this.$dispatch('toast', { type: 'success', message: trans('js.profile.avatar_removed') });
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.profile.failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.uploading = false;
        }
    },

    handleError(error, invalidKey, failedKey) {
        const status = error.response?.status;
        const body = error.response?.data ?? {};

        if (status === 422) {
            this.errors = body.errors ?? {};
            this.message = body.message ?? trans(invalidKey);
        } else if (status === 419) {
            this.message = trans('js.profile.session_expired');
        } else {
            this.message = body.message ?? trans(failedKey);
        }

        this.$dispatch('toast', { type: 'error', message: this.message });
    },
}));

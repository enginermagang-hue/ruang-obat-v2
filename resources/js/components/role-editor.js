import Alpine from 'alpinejs';

import { trans } from './i18n';

Alpine.data('roleEditor', (config = {}) => ({
    mode: 'create',
    roleId: null,
    name: '',
    isSystem: false,
    groups: [],
    selected: [],
    search: '',
    onlySelected: false,
    catalogLoaded: false,
    catalogLoading: false,
    saving: false,
    errors: {},
    message: '',
    labels: config.labels ?? {},
    canUpdate: Boolean(config.canUpdate),

    init() {
        this.loadCatalog();
    },

    get isEditing() {
        return this.mode === 'edit';
    },

    get isAdmin() {
        return this.isEditing && this.name === 'admin_dinas';
    },

    get editReadOnly() {
        return this.isEditing && !this.canUpdate;
    },

    get nameLocked() {
        return this.editReadOnly || (this.isEditing && this.isSystem);
    },

    get matrixLocked() {
        return !this.canUpdate || this.isAdmin;
    },

    get canSave() {
        return !this.saving && this.name.trim() !== '' && this.catalogLoaded && !this.editReadOnly && !this.isAdmin;
    },

    get title() {
        return this.isEditing ? (this.labels.editTitle ?? '') : (this.labels.title ?? '');
    },

    get filteredGroups() {
        const needle = this.search.trim().toLowerCase();

        return this.groups
            .map((group) => {
                const permissions = group.permissions.filter((permission) => {
                    if (this.onlySelected && !this.selected.includes(permission.name)) {
                        return false;
                    }

                    if (needle === '') {
                        return true;
                    }

                    return [
                        permission.name,
                        permission.label,
                        permission.description,
                        group.label,
                    ].some((value) => String(value ?? '').toLowerCase().includes(needle));
                });

                return permissions.length > 0 ? { ...group, permissions } : null;
            })
            .filter((group) => group !== null);
    },

    get visiblePermissions() {
        return this.filteredGroups.flatMap((group) => group.permissions);
    },

    get visibleCount() {
        return this.visiblePermissions.length;
    },

    get totalCount() {
        return this.groups.reduce((total, group) => total + group.permissions.length, 0);
    },

    get selectedCount() {
        return this.groups.reduce(
            (total, group) => total + group.permissions.filter((permission) => this.selected.includes(permission.name)).length,
            0,
        );
    },

    get selectedVisibleCount() {
        return this.visiblePermissions.filter((permission) => this.selected.includes(permission.name)).length;
    },

    get allVisibleSelected() {
        return this.visibleCount > 0 && this.selectedVisibleCount === this.visibleCount;
    },

    get someVisibleSelected() {
        return this.selectedVisibleCount > 0 && this.selectedVisibleCount < this.visibleCount;
    },

    openCreate() {
        if (this.saving) {
            return;
        }

        this.mode = 'create';
        this.roleId = null;
        this.name = '';
        this.isSystem = false;
        this.selected = [];
        this.search = '';
        this.onlySelected = false;
        this.errors = {};
        this.message = '';
        this.ensureCatalog();
        this.openOverlay();
    },

    openEdit(row) {
        if (!row?.id || this.saving) {
            return;
        }

        this.mode = 'edit';
        this.roleId = row.id;
        this.name = row.name ?? '';
        this.isSystem = Boolean(row.is_system);
        this.selected = Array.isArray(row.permissions) ? [...row.permissions] : [];
        this.search = '';
        this.onlySelected = false;
        this.errors = {};
        this.message = '';
        this.ensureCatalog();
        this.openOverlay();
    },

    openOverlay() {
        this.$nextTick(() => window.HSOverlay?.open('#role-modal'));
    },

    close() {
        window.HSOverlay?.close('#role-modal');
    },

    ensureCatalog() {
        if (!this.catalogLoaded && !this.catalogLoading) {
            this.loadCatalog();
        }
    },

    async loadCatalog() {
        if (this.catalogLoading) {
            return;
        }

        this.catalogLoading = true;
        this.message = '';

        try {
            const response = await window.axios.get('/api/v1/permissions');
            this.groups = response.data?.data?.groups ?? [];
            this.catalogLoaded = true;
        } catch {
            this.catalogLoaded = false;
            this.message = trans('js.common.load_failed');
        } finally {
            this.catalogLoading = false;
        }
    },

    isChecked(name) {
        return this.selected.includes(name);
    },

    toggle(name, checked) {
        if (this.matrixLocked) {
            return;
        }

        if (checked) {
            if (!this.selected.includes(name)) {
                this.selected.push(name);
            }
        } else {
            this.selected = this.selected.filter((item) => item !== name);
        }
    },

    toggleVisible(checked) {
        if (this.matrixLocked) {
            return;
        }

        const names = this.visiblePermissions.map((permission) => permission.name);

        this.selected = checked
            ? Array.from(new Set([...this.selected, ...names]))
            : this.selected.filter((name) => !names.includes(name));
    },

    toggleModule(group, checked) {
        if (this.matrixLocked) {
            return;
        }

        const names = group.permissions.map((permission) => permission.name);

        this.selected = checked
            ? Array.from(new Set([...this.selected, ...names]))
            : this.selected.filter((name) => !names.includes(name));
    },

    moduleState(group) {
        const names = group.permissions.map((permission) => permission.name);
        const selected = names.filter((name) => this.selected.includes(name)).length;

        if (selected === 0) {
            return 'none';
        }

        return selected === names.length ? 'all' : 'some';
    },

    async submit() {
        if (!this.canSave) {
            return;
        }

        this.saving = true;
        this.errors = {};
        this.message = '';

        try {
            await window.axios({
                method: this.isEditing ? 'put' : 'post',
                url: this.isEditing ? `/api/v1/roles/${this.roleId}` : '/api/v1/roles',
                data: {
                    name: this.name.trim(),
                    permissions: Array.from(new Set(this.selected)),
                },
            });

            this.$dispatch('toast', { type: 'success', message: this.labels.success ?? trans('js.form.success') });
            this.$dispatch('form-success', { endpoint: '/api/v1/roles' });
            this.close();
        } catch (error) {
            const status = error.response?.status;
            const payload = error.response?.data ?? {};

            if (status === 422) {
                this.errors = payload.errors ?? {};
                this.message = Object.keys(this.errors).length > 0
                    ? trans('js.form.invalid')
                    : (payload.message ?? trans('js.form.invalid'));
            } else if (status === 419) {
                this.message = trans('js.form.session_expired');
                this.$dispatch('toast', { type: 'error', message: this.message });
            } else {
                this.message = payload.message ?? trans('js.form.failed');
                this.$dispatch('toast', { type: 'error', message: this.message });
            }
        } finally {
            this.saving = false;
        }
    },
}));
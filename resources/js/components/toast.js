import Alpine from 'alpinejs';

let sequence = 0;

const classes = {
    success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    error: 'border-red-200 bg-red-50 text-red-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-800',
    info: 'border-sky-200 bg-sky-50 text-sky-800',
};

const dots = {
    success: 'bg-emerald-500',
    error: 'bg-red-500',
    warning: 'bg-amber-500',
    info: 'bg-sky-500',
};

Alpine.data('toastHost', () => ({
    items: [],

    push(detail = {}) {
        const id = ++sequence;
        const toast = {
            id,
            type: detail.type ?? 'info',
            message: detail.message ?? '',
        };

        this.items.push(toast);

        window.setTimeout(() => this.remove(id), Number(detail.duration ?? 4500));
    },

    remove(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },

    tone(type) {
        return classes[type] ?? classes.info;
    },

    dot(type) {
        return dots[type] ?? dots.info;
    },
}));

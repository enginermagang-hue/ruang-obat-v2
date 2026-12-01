import Alpine from 'alpinejs';

const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

const digitsBeforeCaret = (input) => {
    const caret = input.selectionStart ?? input.value.length;

    return input.value.slice(0, caret).replace(/\D/g, '').length;
};

const placeCaretAfterDigits = (input, count) => {
    if (count <= 0) {
        input.setSelectionRange(0, 0);

        return;
    }

    let seen = 0;

    for (let index = 0; index < input.value.length; index += 1) {
        if (/\d/.test(input.value[index])) {
            seen += 1;
        }

        if (seen === count) {
            input.setSelectionRange(index + 1, index + 1);

            return;
        }
    }

    const end = input.value.length;
    input.setSelectionRange(end, end);
};

/**
 * Input rupiah: nilai state disimpan sebagai integer, tampilan memakai
 * pemisah ribuan `id-ID`. Dipakai `x-inputs.rupiah` dan kolom `currency`
 * pada `line-items`.
 *
 * `x-modelable="value"` memungkinkan komponen dipakai dengan `x-model`
 * (mis. `x-model="row[column.key]"`) tanpa kehilangan nilai numerik.
 */
Alpine.data('rupiahInput', (config = {}) => ({
    value: Math.max(0, Math.trunc(Number(config.value) || 0)),
    initial: Math.max(0, Math.trunc(Number(config.value) || 0)),
    min: Math.max(0, Math.trunc(Number(config.min) || 0)),
    max: config.max === null || config.max === undefined ? null : Math.max(0, Math.trunc(Number(config.max))),
    blank: false,
    onChange: typeof config.onChange === 'function' ? config.onChange : null,

    get displayValue() {
        const value = Number(this.value);

        return this.blank ? '' : formatter.format(Number.isFinite(value) ? value : 0);
    },

    /**
     * Mengembalikan nilai ke kondisi awal. `form.reset()` tidak cukup karena
     * `x-bind:value` ikut mengubah nilai default input hidden.
     */
    reset() {
        this.blank = false;
        this.value = this.initial;
    },

    clamp(value) {
        const next = Math.max(this.min, value);

        return this.max === null ? next : Math.min(this.max, next);
    },

    onInput(event) {
        const input = event.target;
        const caretDigits = digitsBeforeCaret(input);
        const digits = String(input.value).replace(/\D/g, '');

        this.blank = digits === '';
        this.value = this.blank ? 0 : this.clamp(Number.parseInt(digits, 10));

        input.value = this.displayValue;
        placeCaretAfterDigits(input, this.blank ? 0 : caretDigits);

        if (this.onChange) {
            // Entangle `x-modelable` menulis balik ke row pada microtask;
            // tunggu dulu agar total/pagu membaca nilai terbaru.
            this.$nextTick(() => this.onChange?.());
        }
    },

    onBlur() {
        this.blank = false;

        if (this.$refs.display) {
            this.$refs.display.value = this.displayValue;
        }
    },
}));

import Alpine from 'alpinejs';

/**
 * Menghubungkan plugin Preline dengan DOM yang dibuat belakangan oleh Alpine.
 *
 * Preline hanya memanggil `autoInit()` sekali saat event `load`, jadi node hasil
 * `x-for`/`x-if`/`x-html` tidak pernah terinisialisasi. Directive ini membuat
 * instance plugin untuk elemen tersebut lalu memanggil `destroy()` saat Alpine
 * melepas node (mis. baris dihapus), sehingga wrapper, listener, dan dropdown
 * tidak tertinggal.
 *
 * Dua mode pemakaian:
 *
 * 1. Tanpa ekspresi — hanya inisialisasi instance, opsi milik markup:
 *      `x-preline:select` pada `<select data-hs-select="...">`
 *
 * 2. Dengan ekspresi — Preline menjadi pemilik opsi (khusus select):
 *      `x-preline:select="{ options: optionsFor(column, row), value: row.id }"`
 *    Opsi disinkronkan lewat `addOption()`/`removeOption()` dan nilai lewat
 *    `setValue()`. Mode ini dipakai `line-items` karena opsinya berubah per
 *    baris (kemasan mengikuti obat) dan tidak bisa dirender lewat `x-for` di
 *    dalam `<select>`.
 */
const PLUGINS = {
    combobox: 'HSCombobox',
    datepicker: 'HSDatepicker',
    dropdown: 'HSDropdown',
    'input-number': 'HSInputNumber',
    select: 'HSSelect',
};

const ERROR_BORDER = ['border-red-400', 'focus:border-red-500', 'focus:ring-red-500/25'];
const NEUTRAL_BORDER = ['border-slate-300', 'focus:border-emerald-600', 'focus:ring-emerald-600/25'];

/**
 * Preline `setValue()` memanggil `selectSingleItem()` yang melakukan
 * `.find(...).selected = true` tanpa guard. Nilai yang belum ada di daftar
 * opsi (mis. nilai edit sebelum opsi async selesai dimuat, atau nilai kosong)
 * akan melempar TypeError. Karena itu nilai kosong/tidak tersedia dibersihkan
 * lewat API internal yang aman.
 */
const applySelectValue = (select, value, availableValues) => {
    if (value === '' || !availableValues.includes(value)) {
        select.clearSelections?.();
        select.value = '';
        select.setNewValue?.();

        return;
    }

    select.setValue(value);
};

const applySelectState = (toggle, config) => {
    if (!toggle) {
        return;
    }

    const invalid = Boolean(config.error);

    ERROR_BORDER.forEach((name) => toggle.classList.toggle(name, invalid));
    NEUTRAL_BORDER.forEach((name) => toggle.classList.toggle(name, !invalid));

    if (invalid) {
        toggle.setAttribute('aria-invalid', 'true');
    } else {
        toggle.removeAttribute('aria-invalid');
    }

    if (invalid && config.errorId) {
        toggle.setAttribute('aria-describedby', String(config.errorId));
    } else {
        toggle.removeAttribute('aria-describedby');
    }

    if (config.label) {
        toggle.setAttribute('aria-label', String(config.label));
    }
};

Alpine.directive('preline', (el, { value, expression }, { cleanup, evaluate, effect }) => {
    const name = value || String(expression ?? '').trim();
    const Klass = PLUGINS[name] ? window[PLUGINS[name]] : undefined;

    if (!Klass) {
        console.warn(`[x-preline] Plugin "${name}" tidak dikenal atau belum diimpor di app.js.`);

        return;
    }

    let instance = null;
    let signature = null;
    let currentValues = [];
    let currentValue = null;
    let numberListeners = [];

    const addNumberListener = (event, handler) => {
        el.addEventListener(event, handler);
        numberListeners.push([event, handler]);
    };

    const removeNumberListeners = () => {
        numberListeners.forEach(([event, handler]) => el.removeEventListener(event, handler));
        numberListeners = [];
    };

    const mount = (options = {}) => {
        if (instance) {
            return instance;
        }

        try {
            instance = Klass.getInstance?.(el) ?? null;
        } catch {
            instance = null;
        }

        // Konstruktor Preline menggabungkan atribut `data-hs-*` dengan options,
        // jadi config dinamis dari Alpine tidak bergantung pada urutan `x-bind`.
        instance ??= new Klass(el, options);

        return instance;
    };

    const teardown = () => {
        removeNumberListeners();

        if (!instance) {
            return;
        }

        // `dropdownScope: "window"` memindahkan dropdown ke <body>, sedangkan
        // destroy() Preline 5.1 hanya menghapus wrapper-nya.
        instance.dropdown?.remove();
        instance.destroy?.();

        instance = null;
        signature = null;
        currentValues = [];
        currentValue = null;
    };

    // Mode adapter opsi hanya untuk plugin yang mendukung addOption/removeOption.
    const supportsOptions = typeof Klass.prototype?.addOption === 'function';
    const optionsExpression = value && expression ? expression : null;

    if (optionsExpression && supportsOptions) {
        effect(() => {
            const config = evaluate(optionsExpression) ?? {};
            const options = Array.isArray(config.options) ? config.options : [];
            const next = options.map((option) => ({
                val: String(option.value ?? ''),
                title: String(option.label ?? ''),
            }));
            const nextSignature = JSON.stringify(next.map((option) => [option.val, option.title]));
            const nextValue = String(config.value ?? '');

            const select = mount(config.config);

            if (nextSignature !== signature) {
                if (currentValues.length > 0) {
                    select.removeOption(currentValues);
                }

                if (next.length > 0) {
                    select.addOption(next);
                }

                currentValues = next.map((option) => option.val);
                signature = nextSignature;

                // removeOption() mengosongkan nilai terpilih, jadi nilai harus
                // dipasang ulang walaupun isinya sama dengan sebelumnya.
                applySelectValue(select, nextValue, currentValues);
                currentValue = nextValue;
            } else if (nextValue !== currentValue) {
                // setValue tidak memicu event change, jadi aman dipanggil untuk
                // nilai edit, reset dependensi, maupun pilihan user.
                applySelectValue(select, nextValue, currentValues);
                currentValue = nextValue;
            }

            applySelectState(select.toggle, config);
        });
    } else if (name === 'input-number' && optionsExpression) {
        let latest = null;

        // Preline Input Number sudah integer-only: handler internalnya memakai
        // parseInt(), menormalkan nilai, lalu memancarkan `change.hs.inputNumber`.
        // Cukup dengarkan event itu untuk menyinkronkan row; tombol +/- dan
        // validasi min/max tetap ditangani Preline.
        const onChange = (event) => {
            if (!instance) {
                return;
            }

            const value = Number(event.detail?.payload?.inputValue ?? instance.inputValue ?? 0);
            latest?.set?.(Number.isFinite(value) ? Math.trunc(value) : 0);
        };

        effect(() => {
            const config = evaluate(optionsExpression) ?? {};
            const next = Math.trunc(Number(config.value ?? 0) || 0);

            latest = config;
            instance = mount(config.config);

            if (numberListeners.length === 0) {
                addNumberListener('change.hs.inputNumber', onChange);
            }

            if (instance.inputValue !== next) {
                instance.inputValue = next;
            }

            // Jangan menimpa input yang sedang diketik.
            if (document.activeElement !== instance.input && Math.trunc(Number(instance.input.value) || 0) !== next) {
                instance.input.value = String(next);
            }
        });
    } else {
        mount();
    }

    cleanup(teardown);
});

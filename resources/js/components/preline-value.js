import Alpine from 'alpinejs';

/**
 * Menyinkronkan nilai record ke komponen UI yang dikendalikan Preline/Alpine.
 *
 * Preline 5.1 `getInstance(target, true)` mengembalikan item koleksi
 * `{ id, element }` — bukan instance plugin. Helper di sini memakai
 * `getInstance(target)` (instance), dijaga agar nilai yang tidak ada di daftar
 * opsi tidak melempar error, dan tetap menyentuh state Alpine untuk komponen
 * yang nilainya di-bind (rupiah, combobox, PIN).
 */

const alpineState = (element) => {
    const wrapper = element instanceof Element ? element.closest('[x-data]') : null;

    if (!wrapper || typeof Alpine?.$data !== 'function') {
        return null;
    }

    try {
        return Alpine.$data(wrapper) ?? null;
    } catch {
        return null;
    }
};

const selectInstance = (select) => {
    if (typeof window.HSSelect?.getInstance !== 'function') {
        return null;
    }

    try {
        return window.HSSelect.getInstance(select) ?? null;
    } catch {
        return null;
    }
};

/**
 * Preline `setValue()` memanggil `selectSingleItem()` yang melakukan
 * `.find(...).selected = true` tanpa guard, sehingga nilai kosong/tidak
 * tersedia melempar TypeError. Nilai seperti itu dibersihkan lewat API
 * internal yang aman (pola yang sama dipakai `preline-bind`).
 *
 * Catatan Preline 5.1: `toggleTextWrapper` selalu dibuat baru dan tidak
 * dimasukkan ke toggle bila markup punya `[data-title]`; akibatnya
 * `setNewValue()` menulis ke node yang sudah terlepas. Judul toggle yang
 * benar-benar tampil diperbarui di sini.
 */
const clearSelect = (instance) => {
    if (typeof instance.clearSelections === 'function') {
        instance.clearSelections();
    }

    instance.value = '';

    if (typeof instance.setNewValue === 'function') {
        instance.setNewValue();
    }

    const title = instance.toggle?.querySelector('[data-title]');

    if (title) {
        title.innerHTML = instance.placeholder ?? '';
    }
};

export const setSelectValue = (select, value) => {
    const requested = Array.isArray(value) ? value.map((item) => String(item ?? '')) : [String(value ?? '')];
    const available = Array.from(select.querySelectorAll('option')).map((option) => option.value);
    const valid = requested.filter((item) => item !== '' && available.includes(item));
    const instance = selectInstance(select);

    if (!instance) {
        select.value = valid[0] ?? '';

        return;
    }

    if (valid.length === 0) {
        clearSelect(instance);

        return;
    }

    instance.setValue(Array.isArray(value) ? valid : valid[0]);
};

export const setNumberValue = (input, value) => {
    const numeric = Math.trunc(Number(value ?? 0));

    input.value = String(Number.isFinite(numeric) ? numeric : 0);

    // Preline Input Number menyimpan `inputValue` internal dan hanya
    // memperbaruinya lewat event `input`; tanpa ini tombol +/- memakai nilai
    // lama dari markup.
    input.dispatchEvent(new Event('input', { bubbles: true }));
};

const setComboboxValue = (field, value) => {
    const wrapper = field.closest('[x-data]');
    const next = String(value ?? '');
    const items = Array.from(wrapper?.querySelectorAll('[data-hs-combo-box-output-item]') ?? []);
    let label = next;

    items.forEach((item) => item.classList.remove('hs-combo-box-selected'));

    for (const item of items) {
        let stored = null;

        try {
            stored = JSON.parse(item.getAttribute('data-hs-combo-box-item-stored-data') ?? 'null');
        } catch {
            stored = null;
        }

        if (stored !== null && String(stored.value ?? '') === next) {
            label = item.querySelector('[data-hs-combo-box-value]')?.textContent?.trim() || label;
            item.classList.add('hs-combo-box-selected');

            break;
        }
    }

    field.value = label;
    field.closest('[data-hs-combo-box]')?.classList.toggle('has-value', next !== '');

    const state = alpineState(field);

    if (state && 'query' in state) {
        state.value = next;
        state.query = label;
    }
};

const setRupiahValue = (field, value) => {
    const state = alpineState(field);

    if (!state || !('displayValue' in state)) {
        return false;
    }

    state.value = Math.max(0, Math.trunc(Number(value) || 0));
    state.blank = false;

    return true;
};

const setPinValue = (field, value) => {
    const state = alpineState(field);

    if (!state || !('pin' in state)) {
        return false;
    }

    const digits = String(value ?? '');
    const group = field.closest('[x-data]')?.querySelector('[data-hs-pin-input]');

    group?.querySelectorAll('[data-hs-pin-input-item]').forEach((input, index) => {
        input.value = digits[index] ?? '';
    });

    state.pin = digits;

    return true;
};

/**
 * Mengisi satu field berdasarkan tipe komponennya. Field yang tidak dikenal
 * cukup di-assign nilainya seperti input biasa.
 */
export const setFormFieldValue = (form, name, value) => {
    // `namedItem()` ikut mencocokkan `id`, sehingga `x-inputs.rupiah` (input
    // tampilan ber-id sama dengan nama field) mengembalikan RadioNodeList.
    // Filter lewat atribut `name` agar hanya kontrol pengirim nilai terpilih.
    const controls = (() => {
        const exact = Array.from(form.elements).filter((element) => element.name === name);

        // Checkbox grup (mis. peran pengguna) dikirim sebagai `name[]`.
        if (exact.length > 0) {
            return exact;
        }

        return Array.from(form.elements).filter((element) => element.name === `${name}[]`);
    })();

    if (controls.length === 0) {
        return;
    }

    // Switch/checkbox Preline punya hidden + checkbox bernama sama (0/1).
    const checkboxes = controls.filter((element) => element.type === 'checkbox');

    if (checkboxes.length > 0) {
        const values = Array.isArray(value) ? value.map(String) : [String(value ?? '')];
        const truthy = value === true || value === 1 || value === '1';

        checkboxes.forEach((checkbox) => {
            checkbox.checked = values.includes(checkbox.value) || truthy;
        });

        return;
    }

    const radios = controls.filter((element) => element.type === 'radio');

    if (radios.length > 0) {
        const next = String(value ?? '');

        radios.forEach((radio) => {
            radio.checked = radio.value === next;
        });

        return;
    }

    const field = controls[0];

    if (!(field instanceof HTMLElement)) {
        return;
    }

    if (field instanceof HTMLInputElement && field.type === 'file') {
        return;
    }

    if (field.tagName === 'SELECT') {
        setSelectValue(field, value);

        return;
    }

    if (field.hasAttribute('data-hs-input-number-input')) {
        setNumberValue(field, value);

        return;
    }

    if (field.hasAttribute('data-hs-datepicker')) {
        field.value = value === null || value === undefined ? '' : String(value);
        field.dispatchEvent(new Event('change', { bubbles: true }));

        return;
    }

    if (field.hasAttribute('data-hs-combo-box-input')) {
        setComboboxValue(field, value);

        return;
    }

    if (field instanceof HTMLInputElement && field.type === 'hidden') {
        if (setRupiahValue(field, value) || setPinValue(field, value)) {
            return;
        }

        field.value = value === null || value === undefined ? '' : String(value);

        return;
    }

    field.value = value === null || value === undefined ? '' : String(value);
};

/**
 * Menyinkronkan ulang state komponen setelah `form.reset()`; `form.reset()`
 * hanya mengembalikan nilai native, sedangkan toggle Preline dan state Alpine
 * tetap menyimpan nilai terakhir.
 */
export const resetFormFieldValue = (field) => {
    if (!(field instanceof HTMLElement)) {
        return;
    }

    if (field.tagName === 'SELECT') {
        setSelectValue(field, '');

        return;
    }

    if (field.hasAttribute('data-hs-input-number-input')) {
        field.dispatchEvent(new Event('input', { bubbles: true }));

        return;
    }

    if (field.hasAttribute('data-hs-combo-box-input')) {
        field.closest('[data-hs-combo-box]')?.classList.remove('has-value');
        field
            .closest('[x-data]')
            ?.querySelectorAll('.hs-combo-box-selected')
            .forEach((item) => item.classList.remove('hs-combo-box-selected'));

        const state = alpineState(field);

        if (state && 'query' in state) {
            state.value = '';
            state.query = '';
        }

        return;
    }

    if (field instanceof HTMLInputElement && field.type === 'hidden') {
        const rupiah = alpineState(field);

        if (rupiah && 'displayValue' in rupiah) {
            if (typeof rupiah.reset === 'function') {
                rupiah.reset();
            } else {
                rupiah.value = 0;
                rupiah.blank = false;
            }

            return;
        }

        if (rupiah && 'pin' in rupiah) {
            if (typeof rupiah.reset === 'function') {
                rupiah.reset();
            } else {
                rupiah.pin = '';
            }
        }
    }
};

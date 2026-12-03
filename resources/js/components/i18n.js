/**
 * Penerjemah ringan untuk komponen JS.
 *
 * Sumber string adalah blok JSON `#js-labels` yang dirender dari `lang/id/js.php`
 * (pola sama dengan `#enum-labels`). Bila blok tidak ada atau key tidak ditemukan,
 * key dikembalikan apa adanya agar masalah terlihat saat pengembangan.
 */
const labels = (() => {
    try {
        const node = document.getElementById('js-labels');

        return node ? JSON.parse(node.textContent) : {};
    } catch {
        return {};
    }
})();

const resolve = (key) =>
    key.split('.').reduce((value, segment) => (value && typeof value === 'object' ? value[segment] : undefined), labels);

/**
 * Ambil nilai mentah (bisa array/objek) dari blok label, tanpa interpolasi.
 */
export function transRaw(key) {
    return resolve(key);
}

export function trans(key, replacements = {}) {
    const value = resolve(key);

    if (typeof value !== 'string') {
        return key;
    }

    return Object.entries(replacements).reduce(
        (result, [name, replacement]) => result.split(`:${name}`).join(String(replacement)),
        value,
    );
}

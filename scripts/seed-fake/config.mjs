/**
 * Konfigurasi data demo Ruang Obat.
 *
 * Node hanya menghasilkan JSON; penulisan ke database tetap dilakukan oleh
 * `FakeDemoSeeder` lewat service Laravel. Semua referensi memakai KODE
 * (fasilitas, sumber dana, supplier, kunci obat) — bukan id database.
 */

/** Jumlah bulan riwayat yang dibuat (selaras ANN: 12 minimum, 24 untuk hash). */
export const WINDOW_MONTHS = 24;

/** Interval pengadaan & distribusi (bulan). */
export const CYCLE_MONTHS = 3;

export const IFK = 'DINKES-01';
export const RS = 'RS-01';
export const PKM = ['PKM-01', 'PKM-02'];
export const PUSTU = {
  'PKM-01': ['PUSTU-01', 'PUSTU-02'],
  'PKM-02': ['PUSTU-03', 'PUSTU-04'],
};

/** Fasilitas yang mencatat pemakaian + faktor relatif terhadap PKM. */
export const USAGE_FACILITIES = [
  { code: 'PKM-01', factor: 1.0 },
  { code: 'PKM-02', factor: 0.8 },
  { code: 'PUSTU-01', factor: 0.35 },
  { code: 'PUSTU-02', factor: 0.25 },
];

export const FUND = 'DAK';
export const SUPPLIER = 'PT PBF Contoh Sejahtera';
export const SUPPLIER_2 = 'PT Distribusi Farmasi Contoh';

/**
 * Obat demo. `key` = generic_name|strength|dosage_form (unik di DrugSeeder).
 * `monthlyPerPkm` = pemakaian bulanan dasar untuk satu Puskesmas.
 */
export const DRUGS = [
  { key: 'parasetamol|500|TABLET', price: 120, pack: 100, monthlyPerPkm: 3000, activity: 'prescription', unitLabel: 'Poli Umum' },
  { key: 'amoksisilin|500|TABLET', price: 600, pack: 100, monthlyPerPkm: 1800, activity: 'prescription', unitLabel: 'Poli Umum' },
  { key: 'ibuprofen|200|TABLET', price: 200, pack: 100, monthlyPerPkm: 1200, activity: 'prescription', unitLabel: 'Poli Umum' },
  { key: 'metformin|500|TABLET', price: 150, pack: 100, monthlyPerPkm: 1500, activity: 'prescription', unitLabel: 'Poli Penyakit Dalam' },
  { key: 'amlodipin|5|TABLET', price: 180, pack: 100, monthlyPerPkm: 1600, activity: 'prescription', unitLabel: 'Poli Penyakit Dalam' },
  { key: 'omeprazol|20|KAPSUL', price: 400, pack: 100, monthlyPerPkm: 900, activity: 'prescription', unitLabel: 'Poli Umum' },
  { key: 'garam oralit||SERBUK', price: 2500, pack: 30, monthlyPerPkm: 600, activity: 'outreach', unitLabel: 'Poli Anak' },
  { key: 'deksametason|5|INJEKSI', price: 3500, pack: 10, monthlyPerPkm: 120, activity: 'procedure', unitLabel: 'UGD' },
];

/** Obat edge-case (tidak dipakai untuk deret pemakaian). */
export const EDGE_DRUGS = {
  expired: { key: 'ketokonazol|2|KRIM', price: 12000, qty: 40 },
  nearEd: { key: 'betametason|0,1|KRIM', price: 8000, qty: 30 },
  return: { key: 'deksametason|5|INJEKSI', price: 3500, qty: 10 },
};

# Verifikasi NFR — Ruang Obat

Dokumen ini mencatat cara memverifikasi NFR yang tidak bisa dijalankan otomatis penuh di test suite
(PHPUnit). Ambang mengikuti `PRD.md` §7 dan `ROADMAP.md`.

## 1. Cakupan otomatis

Jalankan:

```bash
php artisan test --filter="PustuNfrTest|LedgerIntegrityTest|AnnAccuracyTest"
```

Yang diperiksa:

- Halaman Pustu (`/dashboard`, `/stok`, `/pemakaian`) < 500 KB dan respons server < 5 detik.
- Widget sebaran kedaluwarsa ED dirender server (tanpa ChartJS); ChartJS hanya dimuat grafik tren.
- Pagination API dibatasi maksimum 100 baris per halaman.
- `stock_ledger` menolak update/delete di level aplikasi (dan trigger MySQL di produksi).
- Model ANN lulus backtest dengan MAPE < 35% dan SMAPE < 40% pada data sintetis 24 bulan.

## 2. Lighthouse (manual)

Prasyarat: aplikasi berjalan (`composer dev` atau `php artisan serve` + `npm run dev`), lalu login
sebagai `operator.pustu@ruang-obat.test`.

```bash
npx lighthouse http://localhost:8000/dashboard \
  --only-categories=performance,accessibility,best-practices \
  --preset=desktop \
  --output=html --output-path=storage/app/lighthouse-dashboard.html
```

Ulangi untuk `/stok` dan `/pemakaian`. Ambang:

| Metrik                    | Ambang   |
| :------------------------ | :------- |
| Performance score         | ≥ 80     |
| Accessibility score       | ≥ 90     |
| Best practices            | ≥ 90     |
| TTI (emulasi Slow 4G/3G)  | < 5 s    |
| Total byte halaman (HTML) | < 500 KB |

Untuk emulasi 3G gunakan DevTools Lighthouse bawaan Chrome: pilih _Mobile_ + _Simulated throttling_,
lalu bandingkan TTI dan ukuran transfer.

## 3. Konkurensi stok (manual, MySQL)

SQLite tidak mendukung uji baris paralel yang representatif; jalankan di MySQL 8.

1. Siapkan database MySQL production-like dan jalankan migrasi + seeder.
2. Buat satu lot dengan saldo terbatas, mis. 100 base unit.
3. Dapatkan token Bearer dua pengguna yang berwenang menerbitkan SBBK dari fasilitas yang sama.
4. Kirim dua request `POST /api/v1/distributions` **bersamaan** (mis. `k6`, `ab`, atau dua terminal
   `curl`), masing-masing qty 80 terhadap lot yang sama.
5. Ekspektasi:
    - tepat satu request `201`,
    - satu request `422` (stok tidak mencukupi),
    - `stock_lots.qty_on_hand_base` tidak negatif,
    - jumlah entri `stock_ledger` `DISTRIBUTION_OUT` = 1,
    - `stock_in_transit` sesuai qty yang berhasil.

Contoh cek akhir:

```sql
SELECT qty_on_hand_base FROM stock_lots WHERE id = ?;
SELECT COUNT(*) FROM stock_ledger WHERE stock_lot_id = ? AND doc_type = 'DISTRIBUTION_OUT';
```

Ulangi skenario serupa untuk pemakaian (`POST /api/v1/usages/batch`) dan opname approve.

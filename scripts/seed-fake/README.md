# Data Demo (Hybrid Node → Laravel)

Folder ini **hanya menghasilkan JSON**. Tidak ada koneksi database dan tidak ada
package Node tambahan. Penulisan ke database dilakukan oleh `FakeDemoSeeder`
lewat service domain Laravel, sehingga ledger append-only, audit, nomor dokumen,
dan aturan bisnis tetap berlaku.

## Alur

```bash
# 1. Reset + seed master (local/testing)
php artisan migrate:fresh --seed

# 2. Generate JSON + putar ulang ke database (≈8 detik)
npm run seed:fake

# 3. Latih ANN untuk semua pasangan yang memenuhi syarat
php artisan forecast:train --all --sync --epochs=300
```

`--epochs=300` cukup untuk demo (MAPE 2–9%). Default 1000 epoch; tanpa `--sync`
job `TrainDrugModel` dikirim ke queue (jalankan `php artisan queue:work`).

Hanya untuk `local`/`testing`. `FakeDemoSeeder` menolak berjalan di produksi dan
menolak database yang sudah berisi transaksi.

## Isi data

Window **24 bulan** berakhir di bulan lalu (bulan berjalan belum utuh), sehingga
ANN punya 24 titik data dan LPLPO periode terakhir punya saldo awal.

| Kelompok   | Volume | Keterangan                                                                          |
| :--------- | -----: | :---------------------------------------------------------------------------------- |
| PO         |      8 | IFK Dinas, kuartalan, obat dari Fornas                                              |
| Penerimaan |     10 | 9 diposting + 1 draft; 1 item rusak masuk karantina                                 |
| Permintaan |     32 | PKM/Pustu ke induk langsung                                                         |
| SBBK       |     32 | IFK→PKM dan PKM→Pustu, FEFO                                                         |
| BAST       |     32 | 1 BAST sengaja kurang kirim → mutasi `SHORTAGE`                                     |
| Pemakaian  |    768 | 4 fasilitas × 8 obat × 24 bulan                                                     |
| Opname     |      1 | PKM-01, selisih negatif kecil                                                       |
| LPLPO      |      2 | PKM-01 disetujui, PKM-02 draft                                                      |
| RKO        |      2 | PKM-01 terkirim, PKM-02 draft                                                       |
| Edge case  |      5 | 1 lot kedaluwarsa (karantina + musnah), 1 near-ED, 1 retur, 1 draft, 1 terima rusak |

## Struktur

- `config.mjs` — daftar obat (kunci `generic|strength|form`), fasilitas pemakaian,
  faktor volume, sumber dana, window.
- `rng.mjs` — PRNG deterministik (seed tetap) agar data reproducible.
- `generate.mjs` — menyusun timeline event dan menulis `docs/fake-data/transactions.json`.

Ubah volume cukup di `config.mjs`, lalu jalankan ulang:

```bash
npm run seed:fake:generate
php artisan migrate:fresh --seed
npm run seed:fake
```

## Catatan

- Batch demo berprefix `FAKE-`; dokumen memakai `document_sequences` normal.
- Semua tanggal transaksi historis; `stock_ledger.created_at` ikut tanggal dokumen.
- `TrainDrugModels`/`forecast:train` akan melihat 24 bulan penuh, bukan hanya bulan berjalan.
- PO/penerimaan historis membebani pagu **tahun berjalan** karena `BudgetSeeder` hanya menyediakan pagu tahun ini (total demo ≈ Rp314 juta dari pagu DAK Rp1,2 miliar).

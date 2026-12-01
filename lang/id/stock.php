<?php

return [

    'eyebrow' => 'Operasional',

    'index' => [
        'title' => 'Stok & Batch — Ruang Obat',
        'heading' => 'Stok & Batch',
        'description_prefix' => 'Saldo per lot (batch) untuk',
        'facility_fallback' => 'fasilitas Anda',
        'description_suffix' => 'FEFO default: batch dengan ED terdekat dipakai lebih dulu.',
        'dashboard_link' => 'Dashboard',
        'columns' => [
            'drug' => 'Nama Obat',
            'kfa' => 'Kode KFA',
            'batch' => 'Batch',
            'ed' => 'ED',
            'fund_source' => 'Sumber dana',
            'balance' => 'Saldo',
            'value' => 'Nilai',
            'history' => 'Riwayat',
        ],
        'filters' => [
            'all_facility' => 'Semua fasilitas',
            'search_facility' => 'Cari fasilitas…',
            'ed_all' => 'Semua ED',
            'expired' => 'Kedaluwarsa',
            'near6' => '< 6 bulan',
            'near12' => '6–12 bulan',
            'ok' => '> 12 bulan',
        ],
        'highlight' => [
            'lot_count' => ':count lot bersaldo',
            'prioritize_fefo' => 'Prioritaskan FEFO',
            'past_ed' => 'Sudah melewati ED',
            'below_minimum' => 'Obat di bawah minimum',
        ],
        'table' => [
            'title' => 'Saldo per lot',
            'description' => 'Klik Riwayat untuk melihat mutasi ledger lot tersebut.',
            'search' => 'Cari obat, kode KFA, atau batch…',
            'empty_title' => 'Belum ada lot bersaldo',
            'empty_message' => 'Lot akan muncul setelah penerimaan diverifikasi atau distribusi diterima.',
        ],
    ],

    'show' => [
        'title' => 'Detail Batch — Ruang Obat',
        'heading' => 'Riwayat batch',
        'description' => 'Mutasi ledger bersifat append-only; koreksi hanya lewat dokumen resmi.',
        'back' => 'Kembali ke stok',
        'load_failed' => 'Gagal memuat lot',
        'retry' => 'Coba lagi',
        'kfa' => 'KFA',
        'fund_source' => 'Sumber dana',
        'batch' => 'Batch',
        'expired' => 'Kedaluwarsa',
        'balance' => 'Saldo saat ini',
        'stock_value' => 'Nilai persediaan',
        'last_movement' => 'Pergerakan terakhir:',
        'no_movement' => 'belum ada',
        'ledger_title' => 'Mutasi ledger (50 terakhir)',
        'ledger_description' => 'Saldo setelah mutasi adalah hasil append-only, tidak dapat diubah.',
        'empty_ledger_title' => 'Belum ada mutasi',
        'empty_ledger_message' => 'Lot ini belum memiliki entri ledger.',
        'columns' => [
            'time' => 'Waktu',
            'document' => 'Dokumen',
            'in' => 'Masuk',
            'out' => 'Keluar',
            'balance' => 'Saldo',
            'officer' => 'Petugas',
        ],
    ],

    'usage' => [
        'ifk_patient_forbidden' => 'IFK hanya mencatat pemakaian rusak, kedaluwarsa, atau susut — bukan pemakaian pasien.',
        'already_voided' => 'Pemakaian ini sudah dibatalkan.',
        'void_forbidden' => 'Anda tidak berwenang membatalkan pemakaian fasilitas ini.',
    ],

    'ledger' => [
        'immutable_update' => 'Kartu stok append-only: entri tidak boleh diubah.',
        'immutable_delete' => 'Kartu stok append-only: entri tidak boleh dihapus.',
    ],

];

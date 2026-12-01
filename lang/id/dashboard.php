<?php

return [
    'title' => 'Dashboard — Ruang Obat',
    'welcome' => 'Selamat datang',
    'logged_in_as' => 'Anda masuk sebagai',
    'no_role' => 'pengguna tanpa peran',
    'at_facility' => 'di',

    'approvals' => [
        'purchase_order' => 'PO menunggu persetujuan',
        'receipt' => 'Penerimaan menunggu verifikasi',
        'stock_request' => 'Permintaan menunggu persetujuan',
        'opname' => 'Opname menunggu persetujuan',
        'lplpo' => 'LPLPO menunggu persetujuan',
        'rko' => 'RKO menunggu verifikasi',
        'return' => 'Retur menunggu persetujuan',
        'destruction' => 'Pemusnahan menunggu persetujuan',
    ],

    'empty_approvals' => 'Tidak ada dokumen yang menunggu tindakan Anda.',

    'stats' => [
        'stock_drugs' => 'Obat bersaldo',
        'stock_value' => 'Nilai stok',
        'near_ed' => 'Near-ED (< 6 bulan)',
        'expired' => 'Kedaluwarsa',
        'below_minimum' => 'Stok di bawah minimum',
        'dead_stock' => 'Stok mati (> 90 hari)',
        'quarantine' => 'Lot karantina',
        'transit_open' => 'Dalam perjalanan',
        'transit_overdue' => 'Transit > 7 hari',
    ],

    'hints' => [
        'active_lots' => ':count lot aktif',
        'acquisition_cost' => 'Harga perolehan lot bersaldo',
        'fefo_soon' => 'Perlu FEFO / distribusi segera',
        'quarantine_lots' => ':count lot karantina',
        'below_minimum_total' => 'Total obat di bawah stok minimum',
        'dead_stock' => 'Tidak bergerak lebih dari 90 hari',
    ],

    'no_stock_title' => 'Ringkasan stok belum tersedia',
    'no_stock_message' => 'Peran Anda belum memiliki izin membaca stok. Hubungi Admin Dinas bila akses ini dibutuhkan.',

    'expiry_chart' => [
        'title' => 'Sebaran kedaluwarsa lot',
        'description' => 'Berdasarkan tanggal ED dan saldo lot saat ini.',
        'view_stock' => 'Lihat stok',
        'aria' => 'Grafik sebaran kedaluwarsa lot',
    ],

    'near_ed' => [
        'title' => 'Prioritas near-ED',
        'description' => 'Lima lot dengan ED terdekat dalam 12 bulan.',
        'all_batches' => 'Semua batch',
        'empty_title' => 'Tidak ada lot near-ED',
        'empty_message' => 'Semua lot bersaldo memiliki ED lebih dari 12 bulan.',
    ],

    'columns' => [
        'drug' => 'Obat',
        'batch' => 'Batch',
        'ed' => 'ED',
        'remaining' => 'Sisa',
    ],

    'actions' => [
        'title' => 'Menunggu tindakan Anda',
        'description' => 'Dokumen yang dapat Anda setujui atau verifikasi.',
    ],

    'transit_title' => 'Distribusi dalam perjalanan',

    'budget' => [
        'title' => 'Pagu anggaran :year',
        'description' => 'Komitmen dihitung saat PO disetujui; realisasi dari penerimaan.',
    ],
];

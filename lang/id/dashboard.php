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

    'expiry_widget' => [
        'title' => 'Sebaran kedaluwarsa lot',
        'description' => 'Berdasarkan tanggal ED dan saldo lot saat ini.',
        'view_stock' => 'Lihat stok',
        'lots' => 'lot',
        'qty' => ':qty unit',
        'total' => 'Total :count lot bersaldo',
        'labels' => [
            'expired' => 'Kedaluwarsa',
            'lt6' => '< 6 bulan',
            'm6_12' => '6–12 bulan',
            'gt12' => '> 12 bulan',
        ],
        'empty_title' => 'Belum ada lot bersaldo',
        'empty_message' => 'Belum ada lot dengan saldo untuk dihitung sebaran ED-nya.',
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

    'alerts' => [
        'title' => 'Peringatan',
        'description' => 'Hal yang perlu perhatian hari ini.',
        'near_ed_critical' => 'Near-ED kritis (≤ 60 hari)',
        'expired' => 'Lot kedaluwarsa',
        'below_minimum' => 'Obat di bawah stok minimum',
        'transit_overdue' => 'Transit melewati 7 hari',
        'approvals_pending' => 'Dokumen menunggu tindakan',
        'quarantine_lots' => 'Lot dalam karantina',
        'count' => ':count item',
        'all_clear_title' => 'Semua terkendali',
        'all_clear_message' => 'Tidak ada peringatan aktif saat ini.',
    ],

    'trend' => [
        'title' => 'Tren mutasi & pemakaian',
        'description' => 'Dalam 6 bulan terakhir.',
        'incoming' => 'Masuk',
        'outgoing' => 'Keluar',
        'usage' => 'Pemakaian',
        'view_stock' => 'Lihat stok',
        'aria' => 'Grafik tren mutasi dan pemakaian enam bulan',
        'empty_title' => 'Belum ada mutasi',
        'empty_message' => 'Belum ada catatan mutasi stok dalam 6 bulan terakhir.',
    ],

    'activity' => [
        'title' => 'Aktivitas terbaru',
        'description' => 'Aktivitas terakhir di fasilitas Anda.',
        'empty_title' => 'Belum ada aktivitas',
        'empty_message' => 'Belum ada aktivitas tercatat.',
        'by' => 'oleh :name',
        'system' => 'Sistem',
    ],

    'operational' => [
        'title' => 'Kesehatan operasional',
        'description' => 'Ringkasan tahun berjalan.',
        'opname_variance' => 'Varians opname',
        'opname_variance_hint' => 'Neto :net · absolut :absolute unit',
        'fill_rate' => 'Fill-rate LPLPO',
        'fill_rate_hint' => ':granted dari :requested diminta',
        'empty' => 'Belum ada data',
        'forecast_mape' => 'Akurasi forecast (MAPE)',
        'forecast_hint' => ':count model siap',
    ],

    'quick_links' => [
        'title' => 'Pintasan',
        'stock' => 'Stok',
        'usage' => 'Pemakaian',
        'approvals' => 'Persetujuan',
        'forecast' => 'Prediksi',
    ],
];

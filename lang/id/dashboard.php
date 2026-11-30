<?php

return [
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
];

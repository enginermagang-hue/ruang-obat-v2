<?php

return [

    'facility_type' => [
        'DINKES' => 'Dinas Kesehatan',
        'RS' => 'Rumah Sakit',
        'PKM' => 'Puskesmas Induk',
        'PUSTU' => 'Puskesmas Pembantu',
        'PUSKEL' => 'Puskesmas Keliling',
        'POLINDES' => 'Pondok Bersalin Desa',
        'POSYANDU' => 'Posyandu',
    ],

    'fund_source_owner' => [
        'DINKES' => 'Dinas Kesehatan',
        'RS' => 'Rumah Sakit',
        'PKM' => 'Puskesmas',
    ],

    'fund_source_channel' => [
        'VIA_IFK' => 'Disalurkan via IFK',
        'SELF_MANAGED' => 'Mandiri (BLUD/Kapitasi)',
    ],

    'source_channel' => [
        'VIA_IFK' => 'Via IFK',
        'SELF_MANAGED' => 'Mandiri',
    ],

    'po_status' => [
        'draft' => 'Draf',
        'submitted' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'partial' => 'Diterima Sebagian',
        'closed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ],

    'request_status' => [
        'draft' => 'Draf',
        'submitted' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'shipped' => 'Dikirim',
        'received' => 'Diterima',
    ],

    'request_type' => [
        'ROUTINE' => 'Rutin',
        'PROGRAM' => 'Program',
    ],

    'distribution_status' => [
        'draft' => 'Draf',
        'issued' => 'Diterbitkan',
        'in_transit' => 'Dalam Perjalanan',
        'partially_received' => 'Diterima Sebagian',
        'received' => 'Diterima',
        'cancelled' => 'Dibatalkan',
    ],

    'rko_status' => [
        'draft' => 'Draf',
        'submitted' => 'Diajukan',
        'verified' => 'Diverifikasi',
        'rejected' => 'Ditolak',
        'sent' => 'Terkirim',
    ],

    'opname_status' => [
        'draft' => 'Draf',
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],

    'lplpo_status' => [
        'draft' => 'Draf',
        'submitted' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],

    'return_status' => [
        'draft' => 'Draf',
        'approved' => 'Disetujui',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
    ],

    'receipt_status' => [
        'draft' => 'Draf',
        'posted' => 'Diposting',
        'voided' => 'Dibatalkan',
    ],

    'period_type' => [
        'MONTHLY' => 'Bulanan',
        'QUARTERLY' => 'Triwulan',
    ],

    'lot_state' => [
        'AVAILABLE' => 'Tersedia',
        'IN_TRANSIT' => 'Dalam Perjalanan',
        'QUARANTINE' => 'Karantina',
        'DESTROYED' => 'Dimusnahkan',
        'RETURNED' => 'Dikembalikan',
    ],

    'usage_activity' => [
        'prescription' => 'Resep',
        'procedure' => 'Tindakan',
        'outreach' => 'Luar Gedung',
        'damaged' => 'Rusak',
        'expired' => 'Kedaluwarsa',
        'shrinkage' => 'Susut',
    ],

    'receipt_condition' => [
        'good' => 'Baik',
        'damaged' => 'Rusak',
    ],

    'discrepancy_reason' => [
        'damaged' => 'Rusak',
        'lost' => 'Hilang',
        'short_shipped' => 'Kurang Kirim',
    ],

    'risk_role' => [
        'SENSITIVE' => 'Sensitif',
        'OPERATOR' => 'Operator',
    ],

    'user_status' => [
        'pending' => 'Menunggu Aktivasi',
        'active' => 'Aktif',
        'suspended' => 'Ditangguhkan',
        'inactive' => 'Nonaktif',
    ],

    'forecast_status' => [
        'training' => 'Melatih',
        'ready' => 'Siap',
        'failed' => 'Gagal',
    ],

    'ledger_doc_type' => [
        'RECEIPT' => 'Penerimaan',
        'RECEIPT_VOID' => 'Pembatalan Penerimaan',
        'DISTRIBUTION_OUT' => 'Distribusi Keluar',
        'DISTRIBUTION_IN' => 'Distribusi Masuk',
        'USAGE' => 'Pemakaian',
        'USAGE_VOID' => 'Pembatalan Pemakaian',
        'OPNAME_ADJ' => 'Penyesuaian Opname',
        'RETURN_OUT' => 'Retur Keluar',
        'RETURN_IN' => 'Retur Masuk',
        'DESTRUCTION' => 'Pemusnahan',
        'TRANSIT_OUT' => 'Keluar Transit',
        'TRANSIT_IN' => 'Masuk Transit',
        'SHORTAGE' => 'Selisih Kirim',
    ],

    'audit_event_group' => [
        'AUTH' => 'Autentikasi',
        'PO' => 'Purchase Order',
        'RECEIPT' => 'Penerimaan',
        'DISTRIBUTION' => 'Distribusi',
        'BAST' => 'BAST',
        'USAGE' => 'Pemakaian',
        'OPNAME' => 'Opname',
        'RETURN' => 'Retur',
        'DESTRUCTION' => 'Pemusnahan',
        'MASTER' => 'Master Data',
    ],

    'notification_category' => [
        'approval' => 'Persetujuan',
        'near_ed' => 'Near-ED',
        'in_transit' => 'In-Transit',
    ],

];

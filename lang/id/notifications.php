<?php

return [

    'eyebrow' => 'Operasional',

    'index' => [
        'title' => 'Notifikasi — Ruang Obat',
        'heading' => 'Notifikasi',
        'description' => 'Persetujuan, peringatan near-ED, dan status In-Transit yang perlu tindakan Anda.',
        'columns' => [
            'message' => 'Pesan',
            'category' => 'Kategori',
            'created_at' => 'Waktu',
            'status' => 'Status',
        ],
        'table' => [
            'title' => 'Daftar notifikasi',
            'search' => 'Cari notifikasi…',
            'empty_title' => 'Belum ada notifikasi',
            'empty_message' => 'Notifikasi persetujuan dan peringatan akan tampil di sini.',
        ],
        'mark_all_read' => 'Tandai semua dibaca',
        'unread' => ':count belum dibaca',
        'read' => 'Dibaca',
        'unread_status' => 'Belum dibaca',
        'open' => 'Buka',
        'mark_read' => 'Tandai dibaca',
        'read_success' => 'Notifikasi ditandai dibaca.',
        'read_all_success' => 'Semua notifikasi ditandai dibaca.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
    ],

    'categories' => [
        'approval' => 'Persetujuan',
        'near_ed' => 'Near-ED',
        'in_transit' => 'In-Transit',
    ],

    'generic' => [
        'title' => 'Notifikasi',
        'body' => 'Ada pembaruan operasional.',
    ],

    // Kategori persetujuan (workflow dokumen).
    'approval' => [
        'po_submitted' => 'PO perlu disetujui',
        'po_submitted_body' => 'PO :ref menunggu persetujuan Anda.',
        'po_approved' => 'PO disetujui',
        'po_approved_body' => 'PO :ref telah disetujui.',
        'po_rejected' => 'PO ditolak',
        'po_rejected_body' => 'PO :ref ditolak.',
        'po_cancelled' => 'PO dibatalkan',
        'po_cancelled_body' => 'PO :ref dibatalkan.',
        'receipt_verified' => 'Penerimaan diposting',
        'receipt_verified_body' => 'Penerimaan :ref telah diposting dan stok diperbarui.',
        'receipt_voided' => 'Penerimaan dibatalkan',
        'receipt_voided_body' => 'Penerimaan :ref dibatalkan; stok dan pagu dikembalikan.',
        'receipt_draft' => 'Penerimaan menunggu verifikasi',
        'receipt_draft_body' => 'Penerimaan :ref menunggu verifikasi Anda.',
        'request_submitted' => 'Permintaan perlu persetujuan',
        'request_submitted_body' => 'Permintaan :ref menunggu persetujuan Anda.',
        'request_approved' => 'Permintaan disetujui',
        'request_approved_body' => 'Permintaan :ref telah disetujui.',
        'request_rejected' => 'Permintaan ditolak',
        'request_rejected_body' => 'Permintaan :ref ditolak.',
        'opname_submitted' => 'Opname perlu persetujuan',
        'opname_submitted_body' => 'Opname :ref menunggu persetujuan Anda.',
        'opname_approved' => 'Opname disetujui',
        'opname_approved_body' => 'Opname :ref disetujui dan stok disesuaikan.',
        'opname_rejected' => 'Opname ditolak',
        'opname_rejected_body' => 'Opname :ref ditolak.',
        'lplpo_submitted' => 'LPLPO perlu persetujuan',
        'lplpo_submitted_body' => 'LPLPO :ref menunggu persetujuan Anda.',
        'lplpo_approved' => 'LPLPO disetujui',
        'lplpo_approved_body' => 'LPLPO :ref disetujui dan pemberian tersimpan.',
        'rko_submitted' => 'RKO perlu verifikasi',
        'rko_submitted_body' => 'RKO :ref menunggu verifikasi Anda.',
        'rko_verified' => 'RKO terverifikasi',
        'rko_verified_body' => 'RKO :ref telah terverifikasi.',
        'rko_rejected' => 'RKO ditolak',
        'rko_rejected_body' => 'RKO :ref ditolak.',
        'return_approved' => 'Retur disetujui',
        'return_approved_body' => 'Retur :ref telah disetujui.',
        'return_shipped' => 'Retur dikirim',
        'return_shipped_body' => 'Retur :ref telah dikirim ke PBF.',
        'return_completed' => 'Retur selesai',
        'return_completed_body' => 'Retur :ref selesai diproses.',
        'destruction_approved' => 'Pemusnahan disetujui',
        'destruction_approved_body' => 'Berita acara pemusnahan :ref telah disetujui.',
        'destruction_executed' => 'Pemusnahan dieksekusi',
        'destruction_executed_body' => 'Pemusnahan :ref telah dieksekusi; stok dikurangi lewat ledger.',
        'sbbk_in_transit' => 'SBBK menuju fasilitas Anda',
        'sbbk_in_transit_body' => 'SBBK :ref sedang In-Transit ke fasilitas Anda.',
        'bast_received' => 'BAST diterima',
        'bast_received_body' => 'BAST untuk :ref telah diterima.',
        'quarantine_created' => 'Barang masuk karantina',
        'quarantine_created_body' => 'Lot :ref dipindahkan ke karantina.',
    ],

    // Peringatan stok terjadwal (job harian).
    'near_ed' => [
        'expired_title' => 'Lot kedaluwarsa dikarantina',
        'expired_body' => 'Lot :batch (:drug) kedaluwarsa pada :date dan dipindahkan ke karantina.',
        'near_title' => 'Obat mendekati ED',
        'near_body' => 'Lot :batch (:drug) akan kedaluwarsa pada :date.',
    ],

    'in_transit' => [
        'overdue_title' => 'In-Transit melewati SLA',
        'overdue_body' => 'SBBK :ref telah :days hari dalam perjalanan (SLA :sla hari).',
    ],

];

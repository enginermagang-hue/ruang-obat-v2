<?php

return [

    'common' => [
        'search_placeholder' => 'Cari…',
        'empty_title' => 'Belum ada data',
        'retry' => 'Coba lagi',
        'session_expired' => 'Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.',
        'load_failed' => 'Data gagal dimuat. Periksa koneksi lalu coba lagi.',
    ],

    'form' => [
        'success' => 'Data tersimpan.',
        'invalid' => 'Periksa kembali isian formulir.',
        'session_expired' => 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.',
        'failed' => 'Data gagal disimpan. Periksa koneksi lalu coba lagi.',
    ],

    'table' => [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'ed_unknown' => 'ED —',
        'expired' => 'Kedaluwarsa',
        'less_than_month' => '<1 bln',
        'months' => ':count bln',
        'valid_until' => 'Berlaku sampai :date',
        'stock' => 'Stok :qty',
        'stock_empty' => 'Habis',
        'stock_dead' => 'Mati',
        'stock_low' => 'Menipis',
        'stock_overstock' => 'Overstock',
        'stock_safe' => 'Aman',
    ],

    'login' => [
        'incomplete' => 'Data yang dikirim belum lengkap.',
        'throttle' => 'Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.',
        'session_expired' => 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.',
        'connection' => 'Tidak dapat masuk. Periksa koneksi lalu coba lagi.',
    ],

    'opname' => [
        'negative' => 'Jumlah fisik :drug tidak boleh negatif.',
        'reason_required' => 'Alasan wajib diisi untuk setiap baris opname.',
        'demo' => 'Mode demo — opname tidak dikirim.',
        'saved' => 'Opname berhasil disimpan.',
        'invalid' => 'Periksa kembali baris opname.',
        'session_expired' => 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.',
        'failed' => 'Opname gagal disimpan. Periksa koneksi lalu coba lagi.',
    ],

    'receive' => [
        'invalid_qty' => 'Jumlah diterima untuk :drug tidak boleh melebihi SBBK atau kurang dari 0.',
        'reason_required' => 'Alasan selisih wajib dipilih untuk setiap baris yang kurang kirim.',
        'demo' => 'Mode demo — BAST tidak dikirim.',
        'saved' => 'BAST penerimaan tersimpan.',
        'invalid' => 'Periksa kembali jumlah penerimaan.',
        'session_expired' => 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.',
        'failed' => 'BAST gagal disimpan. Periksa koneksi lalu coba lagi.',
    ],

    'stock_lot' => [
        'no_access' => 'Anda tidak memiliki akses ke lot fasilitas ini.',
        'not_found' => 'Lot tidak ditemukan.',
        'load_failed' => 'Data lot gagal dimuat. Coba lagi.',
    ],

    'po' => [
        'channel_via_ifk' => 'Sumber dana VIA_IFK hanya untuk PO di IFK Dinas.',
        'channel_self_dinas' => 'Sumber dana mandiri tidak dipakai di IFK Dinas.',
        'channel_self_blud' => 'Sumber dana mandiri hanya untuk fasilitas BLUD.',
        'created' => 'PO berhasil dibuat.',
        'updated' => 'PO berhasil diperbarui.',
        'invalid' => 'Periksa kembali isian formulir.',
        'forbidden' => 'Anda tidak berwenang pada fasilitas ini.',
        'failed' => 'PO gagal disimpan. Coba lagi.',
        'status_updated' => 'Status PO diperbarui.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
        'deleted' => 'PO draft dihapus.',
        'delete_failed' => 'PO gagal dihapus. Periksa koneksi lalu coba lagi.',
    ],

    'receipt' => [
        'created' => 'Penerimaan berhasil disimpan sebagai draft.',
        'invalid' => 'Periksa kembali isian formulir.',
        'forbidden' => 'Anda tidak berwenang pada fasilitas ini.',
        'failed' => 'Penerimaan gagal disimpan. Coba lagi.',
        'verify_success' => 'Penerimaan diposting dan stok diperbarui.',
        'verify_damaged' => 'Penerimaan diposting. :count item rusak dipindahkan ke karantina.',
        'verify_failed' => 'Verifikasi gagal. Periksa koneksi lalu coba lagi.',
        'over_remaining' => 'Qty melebihi sisa PO. Periksa kembali baris item.',
        'damaged_hint' => 'Item rusak masuk karantina saat posting.',
        'deleted' => 'Penerimaan draft dihapus.',
        'delete_failed' => 'Penerimaan gagal dihapus. Periksa koneksi lalu coba lagi.',
    ],

    'choose_placeholder' => 'Pilih…',

];

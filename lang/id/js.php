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

    'confirm' => [
        'delete_title' => 'Hapus data?',
        'delete_message' => 'Hapus ":name"? Tindakan ini tidak bisa dibatalkan.',
        'delete_confirm' => 'Ya, hapus',
        'delete_success' => 'Data dihapus.',
        'delete_failed' => 'Data gagal dihapus. Periksa koneksi lalu coba lagi.',
        'failed' => 'Tindakan gagal. Periksa koneksi lalu coba lagi.',
        'session_expired' => 'Sesi kedaluwarsa. Muat ulang halaman lalu masuk kembali.',
    ],

    'supplier_import' => [
        'success' => 'Impor selesai: :created dibuat, :updated diperbarui, :skipped dilewati, :failed gagal.',
        'invalid' => 'Periksa kembali berkas impor.',
        'session_expired' => 'Sesi kedaluwarsa. Muat ulang halaman lalu masuk kembali.',
        'failed' => 'Impor gagal diproses. Periksa koneksi lalu coba lagi.',
        'file_required' => 'Pilih berkas terlebih dahulu.',
        'row' => 'Baris :row:',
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

    'stock_drug' => [
        'no_access' => 'Anda tidak memiliki akses ke stok obat ini.',
        'not_found' => 'Obat tidak ditemukan.',
        'load_failed' => 'Data stok obat gagal dimuat. Coba lagi.',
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
        'void_success' => 'Penerimaan dibatalkan; stok dan pagu dikembalikan.',
        'void_failed' => 'Pembatalan penerimaan gagal. Periksa koneksi lalu coba lagi.',
        'void_reason_required' => 'Alasan pembatalan wajib diisi.',
    ],

    'request' => [
        'created' => 'Permintaan berhasil disimpan sebagai draft.',
        'updated' => 'Permintaan berhasil diperbarui.',
        'submitted' => 'Permintaan diajukan untuk persetujuan.',
        'approved' => 'Permintaan disetujui.',
        'rejected' => 'Permintaan ditolak.',
        'deleted' => 'Permintaan draft dihapus.',
        'invalid' => 'Periksa kembali isian formulir.',
        'forbidden' => 'Anda tidak berwenang pada fasilitas ini.',
        'failed' => 'Permintaan gagal disimpan. Coba lagi.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
        'delete_failed' => 'Permintaan gagal dihapus. Periksa koneksi lalu coba lagi.',
        'status_updated' => 'Status permintaan diperbarui.',
    ],

    'sbbk' => [
        'created' => 'SBBK berhasil diterbitkan.',
        'invalid' => 'Periksa kembali isian SBBK.',
        'forbidden' => 'Anda tidak berwenang menerbitkan SBBK dari fasilitas ini.',
        'failed' => 'SBBK gagal diterbitkan. Coba lagi.',
        'fefo_auto' => 'FEFO otomatis',
        'lot_load_failed' => 'Daftar batch gagal dimuat. Coba lagi.',
        'qty_required' => 'Qty keluar wajib lebih dari nol untuk setiap baris.',
        'reason_required' => 'Alasan wajib diisi saat memilih batch di luar FEFO.',
        'stock_empty' => 'Stok tersedia tidak mencukupi.',
        'total_qty' => 'Total qty',
    ],

    'bast' => [
        'invalid' => 'Periksa kembali jumlah penerimaan.',
        'failed' => 'BAST gagal disimpan. Coba lagi.',
        'not_in_transit' => 'SBBK ini tidak dalam status in-transit.',
        'already_received' => 'BAST untuk SBBK ini sudah dibuat.',
        'saved' => 'BAST penerimaan tersimpan.',
    ],

    'usage' => [
        'created' => 'Pemakaian tersimpan.',
        'batch_created' => ':count pemakaian tersimpan.',
        'invalid' => 'Periksa kembali isian pemakaian.',
        'forbidden' => 'Anda tidak berwenang mencatat pemakaian fasilitas ini.',
        'failed' => 'Pemakaian gagal disimpan. Coba lagi.',
        'qty_required' => 'Qty harus lebih dari nol untuk setiap baris.',
        'batch_required' => 'Pilih batch untuk setiap obat.',
        'voided' => 'Pemakaian dibatalkan dan saldo dikembalikan.',
        'void_failed' => 'Void pemakaian gagal. Periksa koneksi lalu coba lagi.',
        'void_reason_required' => 'Alasan void wajib diisi.',
    ],

    'opname_draft' => [
        'created' => 'Opname tersimpan sebagai draft.',
        'updated' => 'Draft opname diperbarui.',
        'deleted' => 'Draft opname dihapus.',
        'invalid' => 'Periksa kembali baris opname.',
        'forbidden' => 'Anda tidak berwenang mengubah opname fasilitas ini.',
        'failed' => 'Opname gagal disimpan. Coba lagi.',
        'delete_failed' => 'Opname gagal dihapus. Periksa koneksi lalu coba lagi.',
        'reason_required' => 'Alasan wajib diisi untuk baris yang memiliki selisih.',
        'line_required' => 'Tambahkan minimal satu baris yang dihitung.',
    ],

    'opname_detail' => [
        'submitted' => 'Opname diajukan untuk persetujuan.',
        'approved' => 'Opname disetujui dan stok disesuaikan.',
        'rejected' => 'Opname ditolak.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
        'deleted' => 'Draft opname dihapus.',
        'delete_failed' => 'Opname gagal dihapus. Periksa koneksi lalu coba lagi.',
    ],

    'lplpo' => [
        'created' => 'LPLPO berhasil dibuat.',
        'invalid' => 'Periksa kembali isian LPLPO.',
        'forbidden' => 'Anda tidak berwenang membuat LPLPO fasilitas ini.',
        'failed' => 'LPLPO gagal dibuat. Coba lagi.',
        'submitted' => 'LPLPO diajukan untuk persetujuan.',
        'approved' => 'LPLPO disetujui dan pemberian tersimpan.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
        'granted_invalid' => 'Jumlah pemberian tidak boleh negatif.',
    ],

    'rko' => [
        'created' => 'RKO berhasil disusun.',
        'invalid' => 'Periksa kembali isian RKO.',
        'forbidden' => 'Anda tidak berwenang menyusun RKO fasilitas ini.',
        'failed' => 'RKO gagal disimpan. Coba lagi.',
        'submitted' => 'RKO diajukan ke Dinas.',
        'verified' => 'RKO terverifikasi.',
        'rejected' => 'RKO ditolak.',
        'sent' => 'RKO ditandai terkirim ke e-Monev.',
        'action_failed' => 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.',
        'reason_required' => 'Alasan penolakan wajib diisi.',
    ],

    'forecast' => [
        'queued' => 'Training model masuk antrean.',
        'invalid' => 'Periksa kembali parameter model.',
        'forbidden' => 'Anda tidak berwenang melatih model fasilitas ini.',
        'failed' => 'Model gagal diantrekan. Coba lagi.',
        'predict_failed' => 'Prediksi gagal. Pastikan model sudah siap.',
        'predicted' => 'Prediksi bulan depan tersimpan.',
        'history_insufficient' => 'Histori pemakaian kurang dari 12 bulan; model tidak dapat dilatih.',
        'retrain' => 'Latih ulang model',
        'retrain_failed' => 'Model gagal dilatih ulang. Coba lagi.',
        'training' => 'Model masih dilatih; tunggu sampai selesai.',
        'poll_failed' => 'Status model gagal dimuat. Coba lagi.',
    ],

    'choose_placeholder' => 'Pilih…',

    'profile' => [
        'saved' => 'Profil berhasil diperbarui.',
        'avatar_uploaded' => 'Foto profil diperbarui.',
        'avatar_removed' => 'Foto profil dihapus.',
        'invalid' => 'Periksa kembali isian formulir.',
        'upload_failed' => 'Foto gagal diunggah. Periksa koneksi lalu coba lagi.',
        'failed' => 'Profil gagal disimpan. Periksa koneksi lalu coba lagi.',
        'session_expired' => 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.',
        'image_invalid' => 'Pilih berkas gambar JPG atau PNG, maksimal 2 MB.',
    ],

    'settings' => [
        'password_updated' => 'Kata sandi berhasil diperbarui.',
        'password_failed' => 'Kata sandi gagal diubah. Periksa kembali isian Anda.',
        'two_factor_enabled' => 'Autentikasi dua faktor aktif.',
        'two_factor_disabled' => 'Autentikasi dua faktor dinonaktifkan.',
        'two_factor_failed' => 'Aksi 2FA gagal. Periksa kode lalu coba lagi.',
        'sessions_revoked' => 'Semua perangkat lain dikeluarkan.',
        'sessions_revoke_failed' => 'Gagal mengeluarkan perangkat. Coba lagi.',
        'notifications_saved' => 'Preferensi notifikasi tersimpan.',
        'appearance_saved' => 'Preferensi tampilan tersimpan.',
        'invalid' => 'Periksa kembali isian formulir.',
        'failed' => 'Gagal menyimpan. Periksa koneksi lalu coba lagi.',
        'session_expired' => 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.',
        'confirm_revoke' => 'Keluarkan semua perangkat? Semua perangkat akan keluar dan perlu masuk ulang.',
    ],

    'dashboard' => [
        'trend_in' => 'Masuk',
        'trend_out' => 'Keluar',
        'trend_usage' => 'Pemakaian',
    ],

    'notifications' => [
        'unread' => ':count baru',
        'mark_all_read' => 'Tandai semua dibaca',
        'view_all' => 'Lihat semua',
        'empty' => 'Belum ada notifikasi.',
        'connecting' => 'Menghubungkan…',
        'polling' => 'Mode polling',
        'read_success' => 'Notifikasi ditandai dibaca.',
        'read_all_success' => 'Semua notifikasi ditandai dibaca.',
        'mark_read_failed' => 'Gagal menandai notifikasi. Periksa koneksi lalu coba lagi.',
        'session_expired' => 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.',
        'open' => 'Buka',
        'mark_read' => 'Tandai dibaca',
    ],

];

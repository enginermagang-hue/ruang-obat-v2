<?php

return [

    'eyebrow' => 'Akun saya',

    'title' => 'Pengaturan — Ruang Obat',
    'heading' => 'Pengaturan',
    'description' => 'Kelola keamanan akun, sesi perangkat, dan preferensi tampilan Anda.',

    'password' => [
        'title' => 'Ubah kata sandi',
        'description' => 'Gunakan kata sandi yang kuat dan tidak dipakai di layanan lain.',
        'current' => 'Kata sandi saat ini',
        'new' => 'Kata sandi baru',
        'confirm' => 'Ulangi kata sandi baru',
        'save' => 'Perbarui kata sandi',
        'saving' => 'Menyimpan…',
    ],

    'two_factor' => [
        'title' => 'Autentikasi dua faktor',
        'description' => 'Lapisan keamanan tambahan saat masuk selain kata sandi.',
        'enabled' => 'Aktif',
        'disabled' => 'Belum aktif',
        'required' => 'Wajib untuk peran Anda',
        'optional' => 'Opsional',
        'enable' => 'Aktifkan 2FA',
        'disable' => 'Nonaktifkan 2FA',
        'scan' => 'Pindai kode QR ini dengan aplikasi autentikator, lalu masukkan kode 6 digit.',
        'manual' => 'Atau masukkan kunci ini secara manual:',
        'code' => 'Kode 6 digit',
        'confirm' => 'Konfirmasi',
        'recovery' => 'Kode pemulihan',
        'recovery_hint' => 'Simpan kode ini di tempat aman. Tiap kode hanya bisa dipakai sekali.',
        'done' => 'Selesai',
        'disable_warning' => 'Menonaktifkan 2FA mengurangi keamanan akun Anda.',
    ],

    'sessions' => [
        'title' => 'Sesi & perangkat',
        'description' => 'Perangkat yang masuk memakai token API akun Anda.',
        'empty' => 'Belum ada sesi perangkat aktif.',
        'device' => 'Perangkat',
        'last_used' => 'Terakhir dipakai',
        'created' => 'Dibuat',
        'never' => 'Belum dipakai',
        'revoke_all' => 'Keluarkan semua perangkat',
        'revoke_warning' => 'Semua perangkat akan keluar dan perlu masuk ulang. Lanjutkan?',
    ],

    'notifications' => [
        'title' => 'Notifikasi',
        'description' => 'Pilih peringatan operasional yang ingin Anda terima.',
        'near_ed' => 'Peringatan obat mendekati kedaluwarsa',
        'near_ed_desc' => 'Beri tahu saat ada batch mendekati tanggal kedaluwarsa.',
        'in_transit' => 'Peringatan pengiriman tertunda',
        'in_transit_desc' => 'Beri tahu saat barang in-transit lebih dari 7 hari.',
        'approval' => 'Antrean persetujuan',
        'approval_desc' => 'Beri tahu saat ada dokumen menunggu persetujuan Anda.',
        'email' => 'Kirim juga lewat email',
        'email_desc' => 'Salin notifikasi penting ke alamat email akun Anda.',
        'email_unavailable' => 'Email belum dikonfigurasi oleh administrator.',
        'save' => 'Simpan notifikasi',
    ],

    'appearance' => [
        'title' => 'Tampilan',
        'description' => 'Sesuaikan tampilan tabel dan animasi sesuai preferensi Anda.',
        'rows_per_page' => 'Baris per halaman',
        'density' => 'Kerapatan tabel',
        'density_comfortable' => 'Nyaman',
        'density_compact' => 'Rapat',
        'content_width' => 'Lebar konten',
        'content_width_desc' => 'Pilih lebar maksimum area konten utama.',
        'content_width_maxwidth' => 'Maksimum 1280px',
        'content_width_fullwidth' => 'Maksimum 1600px',
        'menu_layout' => 'Tampilan menu',
        'menu_layout_desc' => 'Pilih posisi menu navigasi utama.',
        'menu_layout_sidebar' => 'Sidebar',
        'menu_layout_topbar' => 'Topbar (horizontal di bawah header)',
        'reduce_motion' => 'Kurangi animasi',
        'reduce_motion_desc' => 'Matikan transisi dan animasi antarmuka.',
        'save' => 'Simpan tampilan',
    ],

    'aside' => [
        'profile_title' => 'Profil',
        'profile_desc' => 'Ubah foto, nama, dan kontak Anda.',
        'profile_link' => 'Buka profil',
    ],

    'toast' => [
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
    ],

    'confirm' => [
        'revoke_title' => 'Keluarkan semua perangkat?',
        'revoke_message' => 'Semua perangkat akan keluar dan perlu masuk ulang.',
        'revoke_confirm' => 'Ya, keluarkan',
    ],

];

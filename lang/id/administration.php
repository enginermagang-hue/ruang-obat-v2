<?php

return [

    'eyebrow' => 'Administrasi',

    'users' => [
        'title' => 'Pengguna — Ruang Obat',
        'heading' => 'Manajemen pengguna',
        'description' => 'Kelola akun, peran, fasilitas, dan status akses pengguna.',
        'create' => 'Tambah pengguna',
        'columns' => [
            'name' => 'Nama',
            'email' => 'Email',
            'facility' => 'Fasilitas',
            'roles' => 'Peran',
            'status' => 'Status',
            'risk' => 'Risiko peran',
            'last_login' => 'Login terakhir',
            'view' => 'Lihat',
        ],
        'table' => [
            'title' => 'Daftar pengguna',
            'description' => 'Hanya Admin Dinas yang dapat menambah atau mengubah pengguna.',
            'search' => 'Cari nama atau email…',
            'empty_title' => 'Belum ada pengguna',
            'empty_message' => 'Tambahkan akun lalu tetapkan peran dan fasilitasnya.',
        ],
        'form' => [
            'title' => 'Tambah pengguna',
            'edit_title' => 'Ubah pengguna',
            'description' => 'Kata sandi hanya diisi saat membuat akun atau mengganti sandi.',
            'name' => 'Nama lengkap',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'password_hint' => 'Minimal 8 karakter. Kosongkan saat mengubah bila tidak diganti.',
            'facility' => 'Fasilitas',
            'status' => 'Status akun',
            'risk' => 'Risiko peran',
            'whitelist' => 'Izinkan akses (whitelist)',
            'roles' => 'Peran',
            'roles_hint' => 'Pilih minimal satu peran.',
            'success' => 'Data pengguna tersimpan.',
        ],
        'actions' => [
            'delete_confirm' => 'Hapus pengguna ini? Riwayat audit tetap tersimpan.',
        ],
    ],

    'audit' => [
        'index' => [
            'title' => 'Audit Trail — Ruang Obat',
            'heading' => 'Audit trail',
            'description' => 'Catatan append-only untuk autentikasi dan seluruh mutasi dokumen.',
            'columns' => [
                'time' => 'Waktu',
                'group' => 'Grup',
                'event' => 'Aksi',
                'user' => 'Pengguna',
                'facility' => 'Fasilitas',
                'doc_ref' => 'Referensi',
                'ip' => 'IP',
                'view' => 'Lihat',
            ],
            'table' => [
                'title' => 'Daftar audit',
                'description' => 'Klik Lihat untuk memeriksa nilai sebelum/sesudah perubahan.',
                'search' => 'Cari aksi, referensi, atau pengguna…',
                'empty_title' => 'Belum ada audit',
                'empty_message' => 'Audit akan muncul setelah ada aktivitas login atau mutasi data.',
            ],
        ],
        'show' => [
            'title' => 'Audit #:id — Ruang Obat',
            'heading' => 'Detail audit',
            'back' => 'Daftar audit',
            'meta' => [
                'time' => 'Waktu',
                'user' => 'Pengguna',
                'facility' => 'Fasilitas',
                'ip' => 'Alamat IP',
                'agent' => 'User agent',
                'subject' => 'Subjek',
                'doc_ref' => 'Referensi dokumen',
            ],
            'before_title' => 'Sebelum',
            'after_title' => 'Sesudah',
            'empty_value' => '—',
            'no_payload' => 'Tidak ada payload sebelum/sesudah.',
        ],
    ],

];

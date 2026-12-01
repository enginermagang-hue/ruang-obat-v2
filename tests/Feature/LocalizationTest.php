<?php

use Illuminate\Support\Facades\Lang;

/**
 * Daftar seluruh berkas Blade di resources/views (rekursif, terurut).
 *
 * @return array<int, string>
 */
function bladeViewFiles(): array
{
    $root = resource_path('views');
    $files = [];

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

    foreach ($iterator as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

function relativeViewPath(string $path): string
{
    return str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $path);
}

it('resolves every static translation key used in blade views', function () {
    $missing = [];

    foreach (bladeViewFiles() as $path) {
        $contents = file_get_contents($path);

        preg_match_all("/__\(\s*'([^']+)'/", $contents, $single);
        preg_match_all('/__\(\s*"([^"]+)"/', $contents, $double);
        preg_match_all("/@lang\(\s*'([^']+)'/", $contents, $lang);

        foreach (array_merge($single[1], $double[1], $lang[1]) as $key) {
            // Key dinamis (hasil konkatenasi) diverifikasi oleh test perilaku terkait.
            if (str_ends_with($key, '.') || str_contains($key, '$')) {
                continue;
            }

            if (! Lang::has($key)) {
                $missing[] = relativeViewPath($path).' → '.$key;
            }
        }
    }

    expect($missing)->toBe([]);
});

it('keeps indonesian copy out of blade text nodes and labels', function () {
    $stopwords = [
        'Tambah', 'Simpan', 'Batal', 'Hapus', 'Ubah', 'Cari', 'Kembali', 'Daftar',
        'Stok', 'Obat', 'Fasilitas', 'Supplier', 'Sumber', 'Dana', 'Aksi', 'Tanggal',
        'Jumlah', 'Nama', 'Menunggu', 'Semua', 'Tidak', 'Belum', 'Sudah', 'Pilih',
        'Wajib', 'Alasan', 'Total', 'Halaman', 'Baris', 'Penerimaan', 'Pemakaian',
        'Permintaan', 'Distribusi', 'Pengguna', 'Pengaturan', 'Profil', 'Keluar',
        'Masuk', 'Notifikasi', 'Pencarian', 'Pintasan', 'Segera', 'Tutup', 'Memuat',
        'Memproses', 'Gagal', 'Berhasil', 'Kedaluwarsa', 'Berlaku',
    ];

    $pattern = '/(?<![A-Za-z])('.implode('|', $stopwords).')(?![A-Za-z])/';

    $violations = [];

    foreach (bladeViewFiles() as $path) {
        $contents = file_get_contents($path);

        // Hanya periksa teks statis: buang komentar, echo, dan directive Blade.
        $static = preg_replace('/{{--.*?--}}/s', ' ', $contents);
        $static = preg_replace('/{{.*?}}/s', ' ', $static);
        $static = preg_replace('/{!!.*?!!}/s', ' ', $static);
        $static = preg_replace('/@\w+(\([^)]*\))?/', ' ', $static);

        preg_match_all('/>([^<>]+)</s', $static, $textNodes);

        foreach ($textNodes[1] as $node) {
            $node = trim(preg_replace('/\s+/', ' ', $node));

            // Nama produk tidak diterjemahkan.
            $node = str_replace('Ruang Obat', '', $node);

            if ($node === '' || ! preg_match($pattern, $node)) {
                continue;
            }

            $violations[] = relativeViewPath($path).' → teks "'.$node.'"';
        }

        preg_match_all(
            '/\b(?:placeholder|aria-label|alt|title|label|search-placeholder|empty-title|empty-message|success-message|add-label|description|trigger)="([^"{]+)"/',
            $contents,
            $attributes,
        );

        foreach ($attributes[1] as $value) {
            if (preg_match($pattern, $value)) {
                $violations[] = relativeViewPath($path).' → atribut "'.$value.'"';
            }
        }
    }

    expect(array_values(array_unique($violations)))->toBe([]);
});

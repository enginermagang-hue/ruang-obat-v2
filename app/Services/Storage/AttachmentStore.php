<?php

namespace App\Services\Storage;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyimpanan lampiran dokumen (mis. BAST bertanda tangan).
 *
 * Berkas disimpan di disk privat (`local`), bukan disk publik, sehingga hanya
 * bisa diunduh lewat endpoint API yang sudah melewati Policy. Path yang
 * tersimpan di kolom `signed_file_path` selalu relatif terhadap disk.
 */
final class AttachmentStore
{
    public const DISK = 'local';

    /**
     * Simpan berkas unggahan dan kembalikan path relatif terhadap disk.
     */
    public static function put(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, self::DISK);

        if (! is_string($path) || $path === '') {
            abort(500, __('distribution.storage.upload_failed'));
        }

        return $path;
    }

    public static function exists(?string $path): bool
    {
        return is_string($path) && $path !== '' && self::disk()->exists($path);
    }

    public static function delete(?string $path): void
    {
        if (self::exists($path)) {
            self::disk()->delete((string) $path);
        }
    }

    /**
     * Unduh berkas sebagai lampiran; null bila berkas tidak ada.
     */
    public static function download(?string $path, string $filename): ?StreamedResponse
    {
        if (! self::exists($path)) {
            return null;
        }

        return self::disk()->download((string) $path, $filename);
    }

    private static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}

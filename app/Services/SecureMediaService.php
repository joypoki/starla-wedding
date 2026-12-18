<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecureMediaService
{
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Store a validated public image safely with random filename and mandatory GD re-encoding.
     *
     * @throws DomainException
     */
    public function storePublicImage(UploadedFile $file, string $directory): string
    {
        return $this->storeImage($file, $directory, 'public');
    }

    /**
     * Store a validated private payment proof on the 'local' disk (PDF magic-header or GD re-encoded raster).
     *
     * @throws DomainException
     */
    public function storePrivateProof(UploadedFile $file, string $directory = 'payment-proofs'): string
    {
        $cleanDirectory = $this->sanitizeDirectory($directory);
        $ext            = strtolower((string) $file->getClientOriginalExtension());

        if ($ext === 'pdf') {
            $raw = @file_get_contents($file->getRealPath());
            if ($raw === false || ! str_starts_with($raw, '%PDF-')) {
                throw new DomainException('File PDF tidak memiliki signature yang valid.');
            }

            $path = $cleanDirectory . '/' . Str::random(40) . '.pdf';
            Storage::disk('local')->put($path, $raw);

            return $path;
        }

        return $this->storeImage($file, $cleanDirectory, 'local');
    }

    /**
     * Validate and re-encode an uploaded raster image with PHP GD (mandatory, never bypassed).
     *
     * @throws DomainException
     */
    public function storeImage(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $cleanDirectory = $this->sanitizeDirectory($directory);
        $ext            = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            throw new DomainException('Ekstensi file gambar tidak diizinkan.');
        }

        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            throw new DomainException('Ekstensi PHP GD wajib aktif untuk memproses dan mensterilkan gambar secara aman.');
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') {
            throw new DomainException('File gambar tidak dapat dibaca.');
        }

        $imageInfo = @getimagesizefromstring($raw);
        $img       = @imagecreatefromstring($raw);

        if ($imageInfo === false || $img === false) {
            throw new DomainException('File yang diunggah bukan gambar valid yang aman diproses.');
        }

        $mime = $imageInfo['mime'] ?? '';
        if (! in_array($mime, self::ALLOWED_IMAGE_MIMES, true)) {
            imagedestroy($img);
            throw new DomainException('Tipe MIME gambar tidak diizinkan.');
        }

        if ($mime === 'image/png') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            ob_start();
            imagepng($img, null, 6);
            $encoded   = ob_get_clean();
            $targetExt = 'png';
        } else {
            ob_start();
            imagejpeg($img, null, 88);
            $encoded   = ob_get_clean();
            $targetExt = 'jpg';
        }

        imagedestroy($img);

        if ($encoded === false || $encoded === '') {
            throw new DomainException('Gagal memproses ulang gambar secara aman.');
        }

        $path = $cleanDirectory . '/' . Str::random(40) . '.' . $targetExt;
        Storage::disk($disk)->put($path, $encoded);

        return $path;
    }

    /**
     * Delete a relative media path on a specific disk safely (prevents path traversal).
     */
    public function deleteIfValid(?string $path, string $disk = 'public'): void
    {
        if (blank($path) || str_contains($path, '..') || str_contains($path, "\0")) {
            return;
        }

        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * Resolve a safe public URL using the active request host when the file exists on the public disk.
     */
    public static function publicImageUrl(?string $path): ?string
    {
        if (blank($path) || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        if (! Storage::disk('public')->exists($cleanPath)) {
            return null;
        }

        return asset('storage/' . $cleanPath);
    }

    protected function sanitizeDirectory(string $directory): string
    {
        $cleanDirectory = trim(str_replace('\\', '/', $directory), '/');
        if ($cleanDirectory === '' || str_contains($cleanDirectory, '..') || str_contains($cleanDirectory, "\0")) {
            throw new DomainException('Direktori penyimpanan media tidak valid.');
        }

        return $cleanDirectory;
    }
}

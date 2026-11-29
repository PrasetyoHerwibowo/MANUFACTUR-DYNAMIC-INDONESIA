<?php

namespace App\Support;

use App\Services\SupabaseStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Helper unggah/hapus foto dengan validasi Magic Bytes MIME ketat (anti-manipulasi ekstensi).
 *
 * Mendukung penyimpanan ke Supabase Storage secara otomatis jika terkonfigurasi,
 * dengan fallback ke disk "uploads" lokal (folder public/uploads).
 */
class ImageUploader
{
    public const DISK = 'uploads';

    public const MAX_BYTES = 6291456; // 6 MB

    /**
     * Ekstensi aman yang diizinkan (SVG/XML/HTML/PHP dilarang keras).
     *
     * @var array<string, string>
     */
    private const ALLOWED_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validasi ketat berkas gambar menggunakan Magic Bytes + cross-check finfo MIME + ekstensi.
     * Melempar InvalidArgumentException bila berkas dimanipulasi.
     *
     * @return array{mime: string, ext: string}
     */
    public static function validateStrictImage(UploadedFile $file, int $maxBytes = self::MAX_BYTES): array
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException('Berkas foto tidak valid atau gagal diunggah.');
        }

        if ($file->getSize() > $maxBytes) {
            $mb = round($maxBytes / 1048576, 1);
            throw new \InvalidArgumentException("Ukuran foto melebihi batas maksimal {$mb} MB.");
        }

        $clientExt = Str::lower((string) $file->getClientOriginalExtension());
        if (! in_array($clientExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \InvalidArgumentException('Format berkas tidak didukung. Hanya menerima JPG, JPEG, PNG, atau WEBP.');
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            throw new \InvalidArgumentException('Berkas tidak dapat dibaca oleh server.');
        }

        $handle = fopen($realPath, 'rb');
        $header = $handle ? (fread($handle, 512) ?: '') : '';
        if ($handle) {
            fclose($handle);
        }

        // Tolak keras SVG, XML, HTML, PHP, atau script tersembunyi di header
        $lowerHeader = strtolower($header);
        foreach (['<svg', '<?xml', '<?php', '<html', '<script', '<!doctype'] as $forbidden) {
            if (str_contains($lowerHeader, $forbidden)) {
                throw new \InvalidArgumentException('Konten berkas berbahaya atau format SVG/HTML/Script dilarang keras.');
            }
        }

        // Verifikasi Magic Bytes asli
        $isJpeg = strncmp($header, "\xFF\xD8\xFF", 3) === 0;
        $isPng = strncmp($header, "\x89PNG\r\n\x1a\n", 8) === 0;
        $isWebp = strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP';

        if (! $isJpeg && ! $isPng && ! $isWebp) {
            throw new \InvalidArgumentException('Isi berkas bukan gambar asli (Magic Bytes tidak valid / ekstensi dimanipulasi).');
        }

        // Cross-check ekstensi harus cocok dengan Magic Bytes sebenarnya
        if (in_array($clientExt, ['jpg', 'jpeg'], true) && ! $isJpeg) {
            throw new \InvalidArgumentException('Berkas ber-ekstensi JPG namun isinya bukan foto JPEG asli.');
        }
        if ($clientExt === 'png' && ! $isPng) {
            throw new \InvalidArgumentException('Berkas ber-ekstensi PNG namun isinya bukan foto PNG asli.');
        }
        if ($clientExt === 'webp' && ! $isWebp) {
            throw new \InvalidArgumentException('Berkas ber-ekstensi WEBP namun isinya bukan foto WEBP asli.');
        }

        // Cross-check dengan finfo (deteksi MIME level OS)
        $detectedMime = $file->getMimeType();
        if ($detectedMime && ! isset(self::ALLOWED_MAP[$detectedMime])) {
            throw new \InvalidArgumentException('Tipe MIME berkas (' . $detectedMime . ') tidak diizinkan.');
        }

        $trueMime = $isPng ? 'image/png' : ($isWebp ? 'image/webp' : 'image/jpeg');
        $trueExt = self::ALLOWED_MAP[$trueMime];

        return ['mime' => $trueMime, 'ext' => $trueExt];
    }

    /**
     * Simpan file foto ke Supabase Storage (atau lokal jika belum terkonfigurasi).
     */
    public static function store(?UploadedFile $file, string $folder): ?string
    {
        if (! $file) {
            return null;
        }

        $meta = self::validateStrictImage($file);

        $supabase = app(SupabaseStorageService::class);
        if ($supabase->isConfigured()) {
            $supabaseUrl = $supabase->upload($file, $folder);
            if ($supabaseUrl) {
                return $supabaseUrl;
            }
        }

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $name = Str::limit($name ?: 'foto', 40, '');

        $filename = $name . '-' . Str::lower(Str::random(8)) . '.' . $meta['ext'];
        $directory = trim($folder, '/');

        Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);

        return $directory . '/' . $filename;
    }

    public static function delete(?string $path): void
    {
        if (! filled($path)) {
            return;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            $supabase = app(SupabaseStorageService::class);
            $supabase->delete($path);
            return;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    public static function url(?string $path): string
    {
        if (! filled($path)) {
            return self::placeholder();
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return asset('uploads/' . ltrim($path, '/'));
    }

    public static function placeholder(): string
    {
        return asset('uploads/placeholder.svg');
    }
}

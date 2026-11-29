<?php

namespace App\Support;

/**
 * Helper sanitasi & aturan validasi input ketat (Admin Dashboard & REST API).
 */
class InputSanitizer
{
    /** Nama lengkap: HANYA huruf (termasuk beraksen) dan spasi, maks 150 karakter. */
    public const NAME_REGEX = '/^[\p{L}\s]+$/u';
    public const NAME_MAX = 150;

    /** Nomor telepon: HANYA angka (tanpa +, -, spasi). */
    public const PHONE_REGEX = '/^[0-9]{8,20}$/';

    /** Email: hanya huruf, angka, @, ., _, -. */
    public const EMAIL_REGEX = '/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    /** Alamat: huruf, angka, spasi, dan tanda baca standar, maks 255 karakter. */
    public const ADDRESS_REGEX = '/^[\p{L}\p{N}\s.,\/()\-]+$/u';
    public const ADDRESS_MAX = 255;

    /** Teks ketat (Material, Catatan Spesifikasi, Deskripsi): huruf, angka, spasi, dan tanda baca wajar. */
    public const STRICT_TEXT_REGEX = '/^[\p{L}\p{N}\s.,\/():;\-!?&%\'\"\r\n]+$/u';

    /** Angka desimal menggunakan titik (.) untuk input daya, dimensi, bobot. */
    public const DECIMAL_REGEX = '/^[0-9]+(\.[0-9]{1,2})?$/';

    /** Hanya angka bulat positif (harga, kapasitas, phase). */
    public const DIGITS_REGEX = '/^[0-9]+$/';

    /** Bersihkan tag HTML, karakter kontrol, zero-width, dan rapikan spasi. */
    public static function cleanText(?string $value, bool $multiline = false): ?string
    {
        if ($value === null) {
            return null;
        }
        $stripped = strip_tags($value);
        // Hapus karakter kontrol & zero-width
        $stripped = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{200B}-\x{200F}\x{FEFF}]/u', '', $stripped) ?? $stripped;
        if ($multiline) {
            $stripped = preg_replace("/\r\n|\r/", "\n", $stripped) ?? $stripped;
            $stripped = trim($stripped);
        } else {
            $stripped = trim(preg_replace('/\s+/u', ' ', $stripped) ?? $stripped);
        }

        return $stripped === '' ? null : $stripped;
    }

    /** Ambil hanya digit 0-9 dari nomor telepon / harga. */
    public static function digitsOnly(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $clean = preg_replace('/[^0-9]/', '', $value) ?? '';
        return $clean === '' ? null : $clean;
    }

    /** Konversi titik desimal (.) ke koma (,) untuk tampilan Indonesia. */
    public static function decimalToComma(string $value): string
    {
        return str_replace('.', ',', trim($value));
    }

    /** Format harga sesuai aturan Indonesia: Rp450.000.000 (tanpa spasi setelah Rp). */
    public static function formatRupiah(float|int|string|null $amount): string
    {
        $numeric = is_numeric($amount) ? (float) $amount : 0.0;
        return 'Rp' . number_format($numeric, 0, ',', '.');
    }

    /** Operator LIKE yang kompatibel untuk PostgreSQL (ilike) maupun MySQL/SQLite (like). */
    public static function likeOperator(): string
    {
        return \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }
}

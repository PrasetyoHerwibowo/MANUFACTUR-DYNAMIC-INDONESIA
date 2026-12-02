<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Profil perusahaan (satu baris data).
 */
class CompanyProfile extends Model
{
    use HasUuids;
    protected $fillable = [
        'name',
        'tagline',
        'about',
        'vision',
        'mission',
        'address',
        'city',
        'phone',
        'whatsapp',
        'email',
        'website',
        'founded_year',
        'employees',
        'export_countries',
        'logo',
        'hero_image',
        'about_image',
        'map_embed',
        'facebook',
        'instagram',
        'linkedin',
        'youtube',
    ];

    public const DEFAULT_NAME = 'PT Manufactur Dynamic Indonesia';
    public const DEFAULT_ADDRESS = 'Kali Oktak, Karangrejo, Sumbersari / Perum Jember Permai 2';
    public const DEFAULT_CITY = 'Kabupaten Jember, Jawa Timur';

    /**
     * Nilai default agar tampilan website tetap rapi walau data belum diisi admin.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'name' => self::DEFAULT_NAME,
        'tagline' => 'Spesialis Perancangan & Produksi Mesin Pengolahan Kopi dan Kakao',
        'email' => 'info@manufacturdynamic.co.id',
        'address' => self::DEFAULT_ADDRESS,
        'city' => self::DEFAULT_CITY,
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            \Illuminate\Support\Facades\Cache::forget('api_company_info_v1');
            \Illuminate\Support\Facades\Cache::forget('company_admin_phone_v1');
            \App\Support\Site::flushPublicCache();
        });
    }

    public function getPhoneAttribute(?string $value): ?string
    {
        $adminPhone = \Illuminate\Support\Facades\Cache::remember('company_admin_phone_v1', 600, function () {
            return \App\Models\User::query()
                ->where('role', \App\Models\User::ROLE_ADMIN)
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->value('phone') ?? '';
        });

        if (filled($adminPhone)) {
            return $adminPhone;
        }

        if (filled($value)) {
            return $value;
        }

        return null;
    }

    public function getWhatsappAttribute(?string $value): ?string
    {
        $phone = $this->phone;
        if (filled($phone)) {
            return \App\Http\Controllers\Api\CompanyInfoApiController::normalizeWhatsapp($phone);
        }

        return filled($value)
            ? \App\Http\Controllers\Api\CompanyInfoApiController::normalizeWhatsapp($value)
            : null;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? \App\Support\ImageUploader::url($this->logo) : null;
    }

    public function heroUrl(): string
    {
        return $this->hero_image
            ? \App\Support\ImageUploader::url($this->hero_image)
            : \App\Support\ImageUploader::placeholder();
    }

    public function aboutUrl(): string
    {
        if ($this->about_image) {
            return \App\Support\ImageUploader::url($this->about_image);
        }

        if (file_exists(public_path('images/GambarBG.jpg'))) {
            return asset('images/GambarBG.jpg');
        }

        return \App\Support\ImageUploader::placeholder();
    }

    /**
     * Visi/misi disimpan sebagai teks multi-baris.
     *
     * @return list<string>
     */
    public function missionList(): array
    {
        $items = preg_split('/\r\n|\r|\n/', (string) $this->mission) ?: [];

        return array_values(array_filter(array_map('trim', $items), fn ($item) => $item !== ''));
    }

    /**
     * Data yang sudah diisi admin saja (untuk ditampilkan di halaman publik).
     *
     * @return array<string, string>
     */
    public function contactDetails(): array
    {
        return array_filter([
            'Alamat' => $this->address,
            'Kota' => $this->city,
            'Telepon' => $this->phone,
            'WhatsApp' => $this->whatsapp,
            'Email' => $this->email,
            'Website' => $this->website,
        ], fn ($value) => filled($value));
    }
}

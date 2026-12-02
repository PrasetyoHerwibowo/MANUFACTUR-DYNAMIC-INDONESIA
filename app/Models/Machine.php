<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model mesin beserta fungsi mesin dan spesifikasinya.
 */
class Machine extends Model
{
    use HasUuids;
    protected $fillable = [
        'category_id',
        'series',
        'name',
        'slug',
        'model_code',
        'price',
        'function',
        'description',
        'specifications',
        'capacity',
        'power',
        'dimension',
        'weight',
        'material',
        'main_image',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Nilai default form saat menambah data baru.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'is_featured' => false,
        'sort_order' => 0,
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return \Illuminate\Support\Facades\Cache::remember("machine_model_slug_{$value}", 3600, function () use ($value, $field) {
            return parent::resolveRouteBinding($value, $field)?->load(['category', 'images']);
        });
    }

    protected static function booted(): void
    {
        static::saved(function (Machine $machine): void {
            \Illuminate\Support\Facades\Cache::forget("machine_model_slug_{$machine->slug}");
            \Illuminate\Support\Facades\Cache::forget("machine_related_{$machine->id}");
            \Illuminate\Support\Facades\Cache::forget('api_machines_all');
            \Illuminate\Support\Facades\Cache::forget('api_machines_default_v1');
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_category_chart');
            \App\Support\Site::flushPublicCache();
        });

        static::deleted(function (Machine $machine): void {
            \Illuminate\Support\Facades\Cache::forget("machine_model_slug_{$machine->slug}");
            \Illuminate\Support\Facades\Cache::forget("machine_related_{$machine->id}");
            \Illuminate\Support\Facades\Cache::forget('api_machines_all');
            \Illuminate\Support\Facades\Cache::forget('api_machines_default_v1');
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_category_chart');
            \App\Support\Site::flushPublicCache();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(MachineImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeForCoffee(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('series', 'coffee')
              ->orWhere('series', 'both')
              ->orWhere(function ($sub) {
                  $sub->whereNull('series')
                      ->where(function ($inner) {
                          $inner->where('name', 'like', '%kopi%')
                                ->orWhere('name', 'like', '%coffee%')
                                ->orWhere('function', 'like', '%kopi%')
                                ->orWhere('function', 'like', '%coffee%')
                                ->orWhereHas('category', function ($cat) {
                                    $cat->where('series', 'coffee')
                                        ->orWhere('series', 'both')
                                        ->orWhere('name', 'like', '%kopi%')
                                        ->orWhere('slug', 'like', '%kopi%');
                                });
                      });
              });
        });
    }

    public function scopeForCocoa(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('series', 'cocoa')
              ->orWhere('series', 'both')
              ->orWhere(function ($sub) {
                  $sub->whereNull('series')
                      ->where(function ($inner) {
                          $inner->where('name', 'like', '%kakao%')
                                ->orWhere('name', 'like', '%cocoa%')
                                ->orWhere('name', 'like', '%cokelat%')
                                ->orWhere('function', 'like', '%kakao%')
                                ->orWhere('function', 'like', '%cocoa%')
                                ->orWhereHas('category', function ($cat) {
                                    $cat->where('series', 'cocoa')
                                        ->orWhere('series', 'both')
                                        ->orWhere('name', 'like', '%kakao%')
                                        ->orWhere('slug', 'like', '%kakao%');
                                });
                      });
              });
        });
    }

    public function mainImageUrl(): ?string
    {
        if ($this->main_image) {
            return \App\Support\ImageUploader::url($this->main_image);
        }

        $first = $this->images->first();

        return $first ? $first->url() : null;
    }

    public function primaryImageUrl(): ?string
    {
        return $this->mainImageUrl();
    }

    /**
     * Foto utama mesin, dipakai di tampilan publik.
     */
    public function getPhotoAttribute(): string
    {
        return $this->mainImageUrl() ?? \App\Support\ImageUploader::placeholder();
    }

    /**
     * Angka jumlah kapasitas (misal: 20 dari "20 kemasan/menit" atau 500 dari "500 kg/jam").
     */
    public function getCapacityAmountAttribute(): ?string
    {
        if (! $this->capacity) {
            return null;
        }

        if (preg_match('/^([\d]+)/', trim($this->capacity), $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Satuan waktu kapasitas: 'menit' atau 'jam'.
     */
    public function getCapacityUnitAttribute(): string
    {
        if ($this->capacity && str_contains(strtolower($this->capacity), 'menit')) {
            return 'menit';
        }

        return 'jam';
    }

    /**
     * Format harga sesuai standar Indonesia: Rp450.000.000 (tanpa spasi setelah Rp).
     */
    public function formattedPrice(): string
    {
        return \App\Support\InputSanitizer::formatRupiah($this->price);
    }

    /**
     * Tampilan spesifikasi dengan titik desimal otomatis dikonversi ke koma (,).
     */
    public function displayPower(): ?string
    {
        return $this->power ? \App\Support\InputSanitizer::decimalToComma($this->power) : null;
    }

    public function displayDimension(): ?string
    {
        return $this->dimension ? \App\Support\InputSanitizer::decimalToComma($this->dimension) : null;
    }

    public function displayWeight(): ?string
    {
        return $this->weight ? \App\Support\InputSanitizer::decimalToComma($this->weight) : null;
    }

    /**
     * Angka daya dalam kW (misal: "5.5" dari "5,5 kW / 3 phase").
     */
    public function getPowerKwAttribute(): ?string
    {
        if (! $this->power) {
            return null;
        }

        if (preg_match('/^([\d\.,]+)\s*kW/i', $this->power, $matches)) {
            return str_replace(',', '.', $matches[1]);
        }

        if (preg_match('/^([\d\.,]+)/', $this->power, $matches)) {
            return str_replace(',', '.', $matches[1]);
        }

        return null;
    }

    /**
     * Angka phase listrik (misal: "3" dari "5,5 kW / 3 phase").
     */
    public function getPowerPhaseAttribute(): ?string
    {
        if (! $this->power) {
            return null;
        }

        if (preg_match('/(\d+)\s*phase/i', $this->power, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Angka panjang dimensi dalam cm (misal: "180" dari "180 x 90 x 140 cm").
     */
    public function getDimensionLengthAttribute(): ?string
    {
        if (! $this->dimension) {
            return null;
        }

        if (preg_match('/^([\d\.,]+)\s*x\s*([\d\.,]+)\s*x\s*([\d\.,]+)/i', $this->dimension, $matches)) {
            return str_replace(',', '.', $matches[1]);
        }

        return null;
    }

    /**
     * Angka lebar dimensi dalam cm (misal: "90" dari "180 x 90 x 140 cm").
     */
    public function getDimensionWidthAttribute(): ?string
    {
        if (! $this->dimension) {
            return null;
        }

        if (preg_match('/^([\d\.,]+)\s*x\s*([\d\.,]+)\s*x\s*([\d\.,]+)/i', $this->dimension, $matches)) {
            return str_replace(',', '.', $matches[2]);
        }

        return null;
    }

    /**
     * Angka tinggi dimensi dalam cm (misal: "140" dari "180 x 90 x 140 cm").
     */
    public function getDimensionHeightAttribute(): ?string
    {
        if (! $this->dimension) {
            return null;
        }

        if (preg_match('/^([\d\.,]+)\s*x\s*([\d\.,]+)\s*x\s*([\d\.,]+)/i', $this->dimension, $matches)) {
            return str_replace(',', '.', $matches[3]);
        }

        return null;
    }

    /**
     * Angka berat dalam kg (misal: "320" dari "320 kg").
     */
    public function getWeightAmountAttribute(): ?string
    {
        if (! $this->weight) {
            return null;
        }

        if (preg_match('/^([\d\.,]+)\s*kg/i', $this->weight, $matches)) {
            return str_replace(',', '.', $matches[1]);
        }

        if (preg_match('/^([\d\.,]+)/', $this->weight, $matches)) {
            return str_replace(',', '.', $matches[1]);
        }

        return $this->weight;
    }

    /**
     * Spesifikasi tambahan dalam bentuk baris ["Label" => "Nilai"].
     *
     * @return array<string, string>
     */
    public function specificationLines(): array
    {
        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $this->specifications) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (str_contains($trimmed, ':')) {
                $parts = explode(':', $trimmed, 2);
                $label = trim($parts[0]);
                $value = trim($parts[1] ?? '');

                if ($label !== '') {
                    $lines[$label] = $value;
                }
            } else {
                $lines[$trimmed] = '';
            }
        }

        return $lines;
    }
}

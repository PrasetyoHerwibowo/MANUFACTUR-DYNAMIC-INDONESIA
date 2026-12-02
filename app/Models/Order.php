<?php

namespace App\Models;

use App\Support\Reference;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pesanan mesin dari pelanggan beserta status pembayarannya dan timeline manufaktur.
 */
class Order extends Model
{
    use HasUuids;
    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    // 7 Tahap Timeline Produksi Manufaktur
    public const STAGE_VERIFIKASI_DP = 'verifikasi_dp';
    public const STAGE_PERSIAPAN_BAHAN = 'persiapan_bahan';
    public const STAGE_PROSES_PRODUKSI = 'proses_produksi';
    public const STAGE_QUALITY_CONTROL = 'quality_control';
    public const STAGE_MENUNGGU_PELUNASAN = 'menunggu_pelunasan';
    public const STAGE_PENGIRIMAN_INSTALASI = 'pengiriman_instalasi';
    public const STAGE_AFTER_SALES = 'after_sales_service';

    /** Batas waktu pembayaran (dalam jam) sejak kode pembayaran dibuat. */
    public const PAYMENT_WINDOW_HOURS = 12;

    protected $fillable = [
        'customer_id',
        'order_code',
        'is_custom',
        'custom_order_id',
        'serial_number',
        'warranty_period_months',
        'warranty_expiry_date',
        'total_amount',
        'dp_amount',
        'pelunasan_amount',
        'status',
        'production_status',
        'dp_proof',
        'pelunasan_proof',
        'delivery_address',
        'custom_notes',
        'payment_deadline',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'is_custom' => 'boolean',
        'total_amount' => 'decimal:2',
        'dp_amount' => 'decimal:2',
        'pelunasan_amount' => 'decimal:2',
        'payment_deadline' => 'datetime',
        'paid_at' => 'datetime',
        'warranty_period_months' => 'integer',
        'warranty_expiry_date' => 'datetime',
    ];

    protected $attributes = [
        'status' => self::STATUS_MENUNGGU_PEMBAYARAN,
        'production_status' => self::STAGE_VERIFIKASI_DP,
        'total_amount' => 0,
        'dp_amount' => 0,
        'pelunasan_amount' => 0,
    ];

    protected static function booted(): void
    {
        static::saved(function (Order $order) {
            \Illuminate\Support\Facades\Cache::forget('admin_orders_stats');
            if ($order->customer_id) {
                \Illuminate\Support\Facades\Cache::forget("api_orders_customer_{$order->customer_id}");
            }
            \Illuminate\Support\Facades\Cache::forget("api_order_detail_{$order->id}");
            \Illuminate\Support\Facades\Cache::forget("api_order_detail_{$order->order_code}");
        });

        static::deleted(function (Order $order) {
            \Illuminate\Support\Facades\Cache::forget('admin_orders_stats');
            if ($order->customer_id) {
                \Illuminate\Support\Facades\Cache::forget("api_orders_customer_{$order->customer_id}");
            }
            \Illuminate\Support\Facades\Cache::forget("api_order_detail_{$order->id}");
            \Illuminate\Support\Facades\Cache::forget("api_order_detail_{$order->order_code}");
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function customOrder(): BelongsTo
    {
        return $this->belongsTo(CustomOrder::class, 'custom_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function serviceBookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function warrantyClaims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    /**
     * Resolusi Serial Number Mesin.
     * Jika belum diatur di database, dibuatkan otomatis format resmi: SN-TAHUN-MDI-XXXX.
     */
    public function getSerialNumberAttribute(?string $value): string
    {
        if (filled($value)) {
            return $value;
        }

        $year = $this->created_at ? $this->created_at->format('Y') : date('Y');
        return 'SN-' . $year . '-MDI-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Tanggal Berakhir Garansi Resmi (Secara default 2 tahun dari pelunasan/pembuatan).
     */
    public function getWarrantyExpiryDateAttribute(?string $value): \Carbon\Carbon
    {
        if (filled($value)) {
            return \Carbon\Carbon::parse($value);
        }

        $baseDate = $this->paid_at ?: ($this->created_at ?: now());
        return $baseDate->copy()->addMonths($this->warranty_period_months ?: 24);
    }

    /**
     * Cek apakah pesanan masih berada dalam batas waktu masa garansi aktif.
     */
    public function isWarrantyActive(): bool
    {
        return now()->lessThanOrEqualTo($this->warranty_expiry_date);
    }

    /**
     * Cek apakah pembayaran DP 50% sudah diverifikasi lunas/valid.
     */
    public function isDpVerified(): bool
    {
        return $this->payments()
            ->where('status', Payment::STATUS_LUNAS)
            ->where('notes', 'not like', '%Pelunasan%')
            ->exists() || $this->isPelunasanVerified();
    }

    /**
     * Cek apakah pembayaran pelunasan sisa 50% sudah diverifikasi lunas/valid oleh admin.
     */
    public function isPelunasanVerified(): bool
    {
        // 1. Ada record pembayaran pelunasan berstatus lunas
        $hasPaidPelunasan = $this->payments()
            ->where('status', Payment::STATUS_LUNAS)
            ->where('notes', 'like', '%Pelunasan%')
            ->exists();

        // 2. Atau total uang yang tercatat lunas mencukupi total nilai pesanan
        $totalPaid = (float) $this->payments()->where('status', Payment::STATUS_LUNAS)->sum('amount');
        $isPaidInFull = $totalPaid >= (float) $this->total_amount && (float) $this->total_amount > 0;

        return $hasPaidPelunasan || $isPaidInFull || $this->status === self::STATUS_LUNAS;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
            self::STATUS_LUNAS => 'Lunas',
            self::STATUS_GAGAL => 'Gagal',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
        ];
    }

    public static function productionStageLabels(): array
    {
        return [
            self::STAGE_VERIFIKASI_DP => '1. Verifikasi DP',
            self::STAGE_PERSIAPAN_BAHAN => '2. Persiapan Bahan Baku',
            self::STAGE_PROSES_PRODUKSI => '3. Proses Produksi / Assembly',
            self::STAGE_QUALITY_CONTROL => '4. Quality Control (QC)',
            self::STAGE_MENUNGGU_PELUNASAN => '5. Menunggu Pelunasan',
            self::STAGE_PENGIRIMAN_INSTALASI => '6. Pengiriman & Instalasi',
            self::STAGE_AFTER_SALES => '7. After-Sales Service (Layanan Purna Jual)',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status]
            ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function productionStageLabel(): string
    {
        return self::productionStageLabels()[$this->production_status]
            ?? ucfirst(str_replace('_', ' ', (string) $this->production_status));
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(filled($status), fn(Builder $sub) => $sub->where('status', $status));
    }

    public function pendingPayment(): ?Payment
    {
        return $this->payments()
            ->where('status', Payment::STATUS_MENUNGGU)
            ->latest('id')
            ->first();
    }

    public function createPayment(
        string $method,
        ?CarbonInterface $expiresAt = null,
        ?float $amount = null,
        ?string $notes = null,
    ): Payment {
        $payment = $this->payments()->create([
            'payment_code' => Reference::make(Reference::PAYMENT, Payment::class, 'payment_code'),
            'attempt' => $this->payments()->count() + 1,
            'method' => $method,
            'amount' => $amount ?? (float) ($this->dp_amount > 0 ? $this->dp_amount : $this->total_amount),
            'status' => Payment::STATUS_MENUNGGU,
            'expires_at' => $expiresAt ?? now()->addHours(self::PAYMENT_WINDOW_HOURS),
            'notes' => $notes,
        ]);

        $this->forceFill([
            'status' => self::STATUS_MENUNGGU_PEMBAYARAN,
            'paid_at' => null,
            'payment_deadline' => $payment->expires_at,
        ])->save();

        return $payment;
    }

    public function syncStatusFromPayments(): void
    {
        $totalPaid = (float) $this->payments()->where('status', Payment::STATUS_LUNAS)->sum('amount');
        $isFullyPaid = ($totalPaid >= (float) $this->total_amount && (float) $this->total_amount > 0)
            || $this->production_status === self::STAGE_AFTER_SALES;

        if ($isFullyPaid) {
            $latestPaid = $this->payments()->where('status', Payment::STATUS_LUNAS)->latest('paid_at')->first();
            $this->forceFill([
                'status' => self::STATUS_LUNAS,
                'paid_at' => $latestPaid?->paid_at ?? now(),
            ])->save();

            return;
        }

        $pending = $this->payments()->where('status', Payment::STATUS_MENUNGGU)->latest('id')->first();

        if ($pending) {
            $this->forceFill([
                'status' => self::STATUS_MENUNGGU_PEMBAYARAN,
                'paid_at' => null,
                'payment_deadline' => $pending->expires_at,
            ])->save();

            return;
        }

        if ($this->payments()->exists() && $totalPaid == 0) {
            $this->forceFill([
                'status' => self::STATUS_GAGAL,
                'paid_at' => null,
            ])->save();
        }
    }
}

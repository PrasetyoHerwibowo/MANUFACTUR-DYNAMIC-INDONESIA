<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class CustomOrder extends Model
{
    use HasUuids;
    public const STATUS_PENDING = 'pending';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'rfq_code',
        'user_id',
        'customer_id',
        'machine_id',
        'machine_name',
        'desired_capacity',
        'desired_dimension',
        'power_source',
        'quantity',
        'delivery_address',
        'notes',
        'attachment_path',
        'quoted_price',
        'admin_notes',
        'status',
        'order_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'quoted_price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('admin_pending_custom_orders_count');
        });
        static::deleted(function () {
            Cache::forget('admin_pending_custom_orders_count');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Review Admin',
            self::STATUS_QUOTED => 'Penawaran Dikirim',
            self::STATUS_ACCEPTED => 'Disetujui (Menjadi PO)',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }
}

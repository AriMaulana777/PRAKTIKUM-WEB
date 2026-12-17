<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    public const STATUS_RECEIVED      = 'received';
    public const STATUS_ITEM_CHECK    = 'item_check';
    public const STATUS_WASHING       = 'washing';
    public const STATUS_DRYING        = 'drying';
    public const STATUS_IRONING       = 'ironing';
    public const STATUS_FINISHING     = 'finishing';
    public const STATUS_PACKING       = 'packing';
    public const STATUS_QUALITY_CHECK = 'quality_check';
    public const STATUS_READY         = 'ready';

    protected $fillable = [
        'order_id', 'service_id',
        'service_name_snapshot', 'unit_snapshot',
        'quantity', 'unit_price', 'discount_amount', 'additional_fee', 'subtotal',
        'status', 'item_notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'integer',
        'discount_amount' => 'integer',
        'additional_fee' => 'integer',
        'subtotal' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Histori berurutan dari yang terlama (timeline di halaman detail produksi). */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** Histori terbaru di atas (ringkasan di halaman detail order). */
    public function histories(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class)->latest('id');
    }
}

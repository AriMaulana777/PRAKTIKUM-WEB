<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_RECEIVED = 'received';
    public const STATUS_IN_PROCESS = 'in_process';
    public const STATUS_READY = 'ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_PAID = 'paid';

    protected $fillable = [
        'branch_id', 'customer_id', 'order_number',
        'received_at', 'estimated_completion_at', 'completed_at', 'picked_up_at',
        'status', 'payment_status',
        'subtotal', 'discount_amount', 'additional_fee', 'tax_amount', 'total_amount',
        'notes', 'created_by', 'updated_by',
        // di luar modul 3 (fitur Pertemuan 5 dan 7)
        'paid_amount', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'estimated_completion_at' => 'datetime',
        'completed_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'additional_fee' => 'integer',
        'tax_amount' => 'integer',
        'total_amount' => 'integer',
        'paid_amount' => 'integer',
        // enum: nilai di database tetap string yang sama dengan konstanta di atas
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_RECEIVED => 'Diterima',
            self::STATUS_IN_PROCESS => 'Diproses',
            self::STATUS_READY => 'Siap Diambil',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        $value = $this->status instanceof OrderStatus ? $this->status->value : (string) $this->status;

        return self::statusLabels()[$value] ?? $value;
    }

    public function paidAmount(): int
    {
        return (int) $this->payments()->where('status', Payment::STATUS_SUCCESS)->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->paidAmount());
    }

    public function isFullyPaid(): bool
    {
        return $this->paidAmount() >= $this->total_amount;
    }

    /** Sisa tagihan dari salinan paid_amount (untuk tampilan). */
    public function getRemainingAttribute(): int
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }
}

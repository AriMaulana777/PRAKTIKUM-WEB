<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemStatusHistory extends Model
{
    // Hanya created_at (histori tidak pernah diubah); diisi otomatis oleh Eloquent.
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_item_id', 'from_status', 'to_status', 'note', 'changed_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /** Alias lama (dipakai halaman detail order). */
    public function user(): BelongsTo
    {
        return $this->changedBy();
    }
}

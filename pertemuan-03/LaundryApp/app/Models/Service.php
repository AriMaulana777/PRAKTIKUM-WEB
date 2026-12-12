<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    public const UNITS = ['kg', 'pcs', 'pasang', 'm2'];

    protected $fillable = [
        'category_id', 'code', 'name', 'unit', 'base_price',
        'minimum_quantity', 'quantity_step', 'estimated_hours', 'is_active',
    ];

    protected $casts = [
        'base_price' => 'integer',
        'minimum_quantity' => 'decimal:3',
        'quantity_step' => 'decimal:3',
        'estimated_hours' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function branchPrices(): HasMany
    {
        return $this->hasMany(BranchServicePrice::class);
    }
}

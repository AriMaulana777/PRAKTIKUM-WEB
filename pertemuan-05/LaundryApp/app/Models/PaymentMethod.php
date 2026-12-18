<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasFactory;

    public const TYPES = ['cash', 'transfer', 'qris', 'ewallet'];

    protected $fillable = ['code', 'name', 'type', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}

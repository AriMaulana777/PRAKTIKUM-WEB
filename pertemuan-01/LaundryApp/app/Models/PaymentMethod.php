<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['code', 'name', 'type', 'is_active'];

    public const TYPES = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];

    protected $casts = ['is_active' => 'boolean'];
}

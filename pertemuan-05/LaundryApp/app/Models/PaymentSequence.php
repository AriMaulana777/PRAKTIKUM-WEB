<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSequence extends Model
{
    protected $fillable = ['branch_id', 'period', 'last_number'];

    protected $casts = ['last_number' => 'integer'];
}

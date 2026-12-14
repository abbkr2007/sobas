<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TuitionPayment extends Model
{
    protected $fillable = [
        'user_id',
        'programme',
        'email',
        'tuition_amount',
        'instalment',
        'amount',
        'currency',
        'reference',
        'transaction_id',
        'status',
        'authorization_url',
    ];

    protected $casts = [
        'tuition_amount' => 'integer',
        'instalment' => 'integer',
        'amount' => 'integer',
    ];
}

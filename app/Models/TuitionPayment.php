<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TuitionPayment extends Model
{
    public const IN_FULL = 0;

    public const PAYMENT_LABELS = [
        self::IN_FULL => 'School fees (full payment)',
        1 => 'School fees (instalment 1)',
        2 => 'School fees (instalment 2)',
    ];

    protected $fillable = [
        'user_id',
        'programme',
        'email',
        'tuition_amount',
        'instalment',
        'amount',
        'portal_charge',
        'paystack_surcharge',
        'fees_included',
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
        'portal_charge' => 'integer',
        'paystack_surcharge' => 'integer',
        'fees_included' => 'boolean',
    ];
}

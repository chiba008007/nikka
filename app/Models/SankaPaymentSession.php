<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SankaPaymentSession extends Model
{
    protected $table = 'sanka_payment_sessions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'registration_data',
        'stripe_mode',
        'registration_fee_amount',
        'banquet_fee_amount',
        'participation_stripe_session_id',
        'participation_stripe_payment_id',
        'banquet_stripe_session_id',
        'banquet_stripe_payment_id',
        'participation_paid_at',
        'banquet_paid_at',
        'completed_at',
    ];

    protected $casts = [
        'registration_data' => 'encrypted:array',
        'registration_fee_amount' => 'integer',
        'banquet_fee_amount' => 'integer',
        'participation_paid_at' => 'datetime',
        'banquet_paid_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $hidden = [
        'registration_data',
    ];
}

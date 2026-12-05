<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'booking_id', 'gateway', 'gateway_order_id',
        'gateway_payment_id', 'gateway_signature',
        'amount_inr', 'status', 'payload_json',
    ];

    protected function casts(): array
    {
        return ['payload_json' => 'array'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

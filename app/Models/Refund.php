<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = ['payment_id', 'booking_id', 'amount_inr', 'reason', 'status', 'gateway_refund_id'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

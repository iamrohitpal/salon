<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEarning extends Model
{
    protected $fillable = [
        'salon_id', 'booking_id', 'gross_amount_inr',
        'commission_rate_pct', 'commission_amount_inr',
        'net_earning_inr', 'payout_id', 'status',
    ];

    protected function casts(): array
    {
        return ['commission_rate_pct' => 'float'];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}

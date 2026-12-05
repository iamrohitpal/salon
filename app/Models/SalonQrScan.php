<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalonQrScan extends Model
{
    public $timestamps = false;
    protected $fillable = ['salon_id', 'qr_code_id', 'session_token', 'device_type', 'converted_booking_id', 'scanned_at'];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime'];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(SalonQrCode::class, 'qr_code_id');
    }

    public function convertedBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'converted_booking_id');
    }
}

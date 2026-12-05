<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingService extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'booking_id', 'salon_service_id', 'worker_id',
        'service_name_en', 'service_name_hi', 'price_inr',
        'duration_minutes', 'start_at', 'end_at',
    ];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function salonService(): BelongsTo
    {
        return $this->belongsTo(SalonService::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}

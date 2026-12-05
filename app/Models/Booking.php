<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_code', 'salon_id', 'customer_id', 'worker_id',
        'booking_date', 'start_at', 'end_at', 'total_duration_minutes',
        'subtotal_inr', 'discount_inr', 'tax_inr', 'total_amount_inr', 'paid_amount_inr',
        'payment_method', 'payment_status', 'status',
        'booking_source', 'qr_code_id', 'coupon_id', 'notes', 'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderByDesc('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(SalonQrCode::class, 'qr_code_id');
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function earning(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VendorEarning::class);
    }
}

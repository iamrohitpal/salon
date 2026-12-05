<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Salon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_id', 'slug', 'name_en', 'name_hi', 'description_en', 'description_hi',
        'salon_type', 'logo_url', 'cover_image_url', 'phone', 'email',
        'address_line', 'area', 'city', 'pin_code', 'latitude', 'longitude',
        'google_place_id', 'google_reviews_synced_at',
        'avg_rating', 'total_reviews', 'total_bookings', 'starting_price_inr',
        'commission_rate_pct', 'slot_interval_minutes', 'advance_payment_pct',
        'is_verified', 'is_featured', 'status', 'policies_en', 'policies_hi',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'google_reviews_synced_at' => 'datetime',
            'avg_rating' => 'float',
            'commission_rate_pct' => 'float',
            'is_verified' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(SalonImage::class)->orderBy('sort_order');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(SalonHour::class)->orderBy('day_of_week');
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(SalonHoliday::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(SalonService::class);
    }

    public function activeServices(): HasMany
    {
        return $this->hasMany(SalonService::class)->where('is_active', true);
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }

    public function activeWorkers(): HasMany
    {
        return $this->hasMany(Worker::class)->where('is_active', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function qrCode(): HasOne
    {
        return $this->hasOne(SalonQrCode::class);
    }

    public function qrScans(): HasMany
    {
        return $this->hasMany(SalonQrScan::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'published');
    }

    public function googleReviews(): HasMany
    {
        return $this->hasMany(GoogleReview::class)->orderByDesc('reviewed_at');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(VendorEarning::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function blockedSlots(): HasMany
    {
        return $this->hasMany(BlockedSlot::class);
    }

    public function refreshStartingPrice(): void
    {
        $min = $this->services()
            ->where('is_active', true)
            ->get()
            ->map(fn ($s) => $s->discounted_price_inr ?? $s->price_inr)
            ->min();

        $this->update(['starting_price_inr' => $min ?? 0]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Worker extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'salon_id', 'user_id', 'name', 'phone', 'photo_url',
        'designation_en', 'designation_hi', 'experience_years',
        'specialization_en', 'specialization_hi', 'bio_en', 'bio_hi',
        'avg_rating', 'total_reviews', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'avg_rating' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(SalonService::class, 'worker_services');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(WorkerSchedule::class)->orderBy('day_of_week');
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(WorkerHoliday::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'published');
    }
}

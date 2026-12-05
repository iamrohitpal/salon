<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalonService extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'salon_id', 'category_id', 'service_type_id', 'name_en', 'name_hi',
        'description_en', 'description_hi', 'image_url',
        'price_inr', 'discounted_price_inr', 'duration_minutes',
        'buffer_minutes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(Worker::class, 'worker_services');
    }

    public function effectivePrice(): int
    {
        return $this->discounted_price_inr ?: $this->price_inr;
    }
}

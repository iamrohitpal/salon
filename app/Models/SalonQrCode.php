<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalonQrCode extends Model
{
    protected $fillable = [
        'salon_id', 'qr_code_code', 'target_url',
        'stand_template', 'is_active', 'regenerated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'regenerated_at' => 'datetime',
        ];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(SalonQrScan::class, 'qr_code_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'qr_code_id');
    }
}

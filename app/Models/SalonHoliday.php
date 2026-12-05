<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalonHoliday extends Model
{
    protected $fillable = ['salon_id', 'holiday_date', 'reason_en', 'reason_hi'];

    protected function casts(): array
    {
        return ['holiday_date' => 'date:Y-m-d'];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}

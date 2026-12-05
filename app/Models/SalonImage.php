<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalonImage extends Model
{
    protected $fillable = ['salon_id', 'image_url', 'caption_en', 'caption_hi', 'sort_order'];

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}

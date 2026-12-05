<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favourite extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id', 'salon_id', 'worker_id', 'created_at'];

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}

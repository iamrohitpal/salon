<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedSlot extends Model
{
    protected $fillable = ['salon_id', 'worker_id', 'blocked_date', 'start_time', 'end_time', 'reason'];

    protected function casts(): array
    {
        return ['blocked_date' => 'date:Y-m-d'];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}

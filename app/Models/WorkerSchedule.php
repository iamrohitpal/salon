<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerSchedule extends Model
{
    public $timestamps = false;
    protected $fillable = ['worker_id', 'day_of_week', 'start_time', 'end_time', 'break_start_time', 'break_end_time', 'is_off'];

    protected function casts(): array
    {
        return ['is_off' => 'boolean'];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}

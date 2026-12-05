<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id', 'action', 'auditable_type', 'auditable_id', 'meta_json', 'ip_address', 'created_at'];

    protected function casts(): array
    {
        return ['meta_json' => 'array', 'created_at' => 'datetime'];
    }
}

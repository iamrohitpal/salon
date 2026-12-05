<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPage extends Model
{
    protected $fillable = ['slug', 'title_en', 'title_hi', 'content_en', 'content_hi', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

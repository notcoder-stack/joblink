<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    protected function casts(): array
    {
        return ['details' => 'array', 'published_at' => 'datetime', 'step' => 'integer'];
    }
}

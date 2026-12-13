<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationDraft extends Model
{
    protected $casts = ['contact' => 'array'];
}

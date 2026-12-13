<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    public static function payLabel(array $details): ?string
    {
        $mode = $details['pay_mode'] ?? 'Undisclosed';
        if ($mode === 'Undisclosed') {
            return null;
        }

        $prefix = in_array($mode, ['Up to', 'Starting at'], true) ? $mode.' ' : '';
        $range = $mode === 'Range' ? ' – '.number_format($details['maximum'], 2) : '';

        return $prefix.number_format($details['pay'], 2).$range.' MAD per '.$details['frequency'];
    }

    protected function casts(): array
    {
        return ['details' => 'array', 'published_at' => 'datetime', 'step' => 'integer'];
    }
}

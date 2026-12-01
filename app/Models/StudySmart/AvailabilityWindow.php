<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class AvailabilityWindow extends Model
{
    protected $table = 'ss_availability_windows';

    protected $fillable = [
        'user_id',
        'weekday',
        'specific_date',
        'start_minute',
        'end_minute',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'specific_date' => 'date:Y-m-d',
            'start_minute' => 'integer',
            'end_minute' => 'integer',
        ];
    }
}

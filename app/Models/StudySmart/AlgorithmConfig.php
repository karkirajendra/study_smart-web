<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class AlgorithmConfig extends Model
{
    protected $table = 'ss_algorithm_configs';

    protected $fillable = [
        'version',
        'config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

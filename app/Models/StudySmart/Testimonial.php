<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $table = 'ss_testimonials';

    protected $fillable = ['name', 'role', 'description', 'image_url', 'rating', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'position' => 'integer', 'is_active' => 'boolean'];
    }
}

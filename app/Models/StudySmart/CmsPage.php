<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class CmsPage extends Model
{
    protected $table = 'ss_cms_pages';

    protected $fillable = ['slug', 'title', 'body', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}

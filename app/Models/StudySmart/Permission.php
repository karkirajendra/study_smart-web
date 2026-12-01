<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $table = 'ss_permissions';

    protected $fillable = ['key', 'description'];
}

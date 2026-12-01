<?php

declare(strict_types=1);

namespace App\Support\StudySmart;

use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    /** @return array<int, mixed> */
    public static function new(): array
    {
        return ['required', 'confirmed', Password::min(10)->letters()->numbers()];
    }
}

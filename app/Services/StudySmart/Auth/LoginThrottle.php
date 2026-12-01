<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Auth;

use App\Services\StudySmart\Mail\EmailTemplates;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Locks an account after repeated failed passwords, per email address (not per IP), so that spreading guesses
 * across addresses does not help an attacker. The student is told once, by email, when the lock starts.
 */
final class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 900;

    public static function key(string $email): string
    {
        return 'studysmart-login:'.sha1(strtolower(trim($email)));
    }

    public static function assertNotLocked(string $email): void
    {
        $key = self::key($email);
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'email' => ["This account is temporarily locked after too many failed attempts. Try again in {$minutes} minute(s), or reset your password."],
            ]);
        }
    }

    /** @return bool true when this failure starts the lock */
    public static function failed(string $email, ?string $name = null): bool
    {
        $key = self::key($email);
        RateLimiter::hit($key, self::LOCK_SECONDS);

        if (RateLimiter::attempts($key) === self::MAX_ATTEMPTS) {
            EmailTemplates::send('auth.account_locked', $email, [
                'name' => $name ?? 'there',
                'minutes' => (int) (self::LOCK_SECONDS / 60),
            ]);

            return true;
        }

        return false;
    }

    public static function clear(string $email): void
    {
        RateLimiter::clear(self::key($email));
    }
}

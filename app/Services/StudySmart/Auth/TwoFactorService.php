<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Auth;

use App\Models\User;
use App\Support\StudySmart\Totp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Two-factor authentication with TOTP and single-use recovery codes.
 * Secrets and recovery codes are stored encrypted (User casts); recovery codes are hashed.
 */
final class TwoFactorService
{
    public const RECOVERY_CODE_COUNT = 8;

    /** @return array{secret: string, otpauth_uri: string, qr_svg: string} */
    public function begin(User $user): array
    {
        $secret = Totp::generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $uri = Totp::provisioningUri($secret, (string) $user->email);
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200, 2),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd(),
        );

        return [
            'secret' => $secret,
            'otpauth_uri' => $uri,
            // Generated on the server from the secret; the SVG contains no script.
            'qr_svg' => (new \BaconQrCode\Writer($renderer))->writeString($uri),
        ];
    }

    /** @return list<string> plain recovery codes, shown once */
    public function confirm(User $user, string $code): array
    {
        $step = $user->two_factor_secret
            ? Totp::verify((string) $user->two_factor_secret, $code, null)
            : null;
        if ($step === null) {
            throw ValidationException::withMessages(['code' => ['That code is not correct. Check your authenticator app and try again.']]);
        }

        $codes = $this->newRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map(fn (string $c) => Hash::make($c), $codes),
        ])->save();

        return $codes;
    }

    /** Verify a login challenge. Records the used step so the same code cannot be replayed. */
    public function verifyCode(User $user, string $code): bool
    {
        $step = Totp::verify((string) $user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step === null) {
            return false;
        }
        $user->forceFill(['two_factor_last_step' => $step])->save();

        return true;
    }

    /** Consume a single-use recovery code. */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $hashes = $user->two_factor_recovery_codes ?? [];
        $normalised = strtolower(trim($code));
        foreach ($hashes as $index => $hash) {
            if (Hash::check($normalised, $hash)) {
                unset($hashes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn (string $c) => Hash::make($c), $codes)])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /** @return list<string> */
    private function newRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = strtolower(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }
}

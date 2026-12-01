<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\Support\StudySmart\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** RFC 6238 Appendix B vector (SHA-1, secret "12345678901234567890"), 6-digit form. */
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_matches_rfc6238_test_vectors(): void
    {
        $this->assertSame('287082', Totp::codeAt(self::SECRET, intdiv(59, 30)));
        $this->assertSame('081804', Totp::codeAt(self::SECRET, intdiv(1111111109, 30)));
    }

    public function test_accepts_adjacent_step_and_rejects_replay_and_bad_codes(): void
    {
        $now = 1111111109;
        $step = intdiv($now, 30);
        $code = Totp::codeAt(self::SECRET, $step + 1); // one step ahead: within the drift window

        $matched = Totp::verify(self::SECRET, $code, null, $now);
        $this->assertSame($step + 1, $matched);

        // The same code is rejected once that step has been used.
        $this->assertNull(Totp::verify(self::SECRET, $code, $matched, $now));
        $this->assertNull(Totp::verify(self::SECRET, '000000', null, $now));
        $this->assertNull(Totp::verify(self::SECRET, 'abc', null, $now));
    }

    public function test_generated_secrets_are_base32_and_uri_is_well_formed(): void
    {
        $secret = Totp::generateSecret();
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertStringStartsWith('otpauth://totp/', Totp::provisioningUri($secret, 'a@b.test'));
    }
}

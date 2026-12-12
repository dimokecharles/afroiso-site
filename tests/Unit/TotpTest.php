<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** The RFC 6238 test secret "12345678901234567890" in base32. */
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_codes_match_the_rfc_6238_test_vectors(): void
    {
        $this->assertSame('287082', Totp::code(self::SECRET, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code(self::SECRET, intdiv(1111111109, 30)));
        $this->assertSame('050471', Totp::code(self::SECRET, intdiv(1111111111, 30)));
        $this->assertSame('005924', Totp::code(self::SECRET, intdiv(1234567890, 30)));
    }

    public function test_base32_round_trips(): void
    {
        $this->assertSame('12345678901234567890', Totp::base32Decode(self::SECRET));
        $this->assertSame(self::SECRET, Totp::base32Encode('12345678901234567890'));
        $secret = Totp::generateSecret();
        $this->assertSame(32, strlen($secret));
        $this->assertSame($secret, Totp::base32Encode(Totp::base32Decode($secret)));
    }

    public function test_verify_accepts_the_current_and_neighbouring_steps_but_not_a_reused_one(): void
    {
        $time = 1111111109;
        $step = intdiv($time, 30);

        $this->assertSame($step, Totp::verify(self::SECRET, '081804', null, $time));
        $this->assertSame($step, Totp::verify(self::SECRET, '081 804', null, $time));
        $this->assertSame($step - 1, Totp::verify(self::SECRET, Totp::code(self::SECRET, $step - 1), null, $time));
        $this->assertNull(Totp::verify(self::SECRET, Totp::code(self::SECRET, $step - 3), null, $time));
        $this->assertNull(Totp::verify(self::SECRET, '081804', $step, $time));
        $this->assertNull(Totp::verify(self::SECRET, '12345', null, $time));
        $this->assertNull(Totp::verify(self::SECRET, 'abcdef', null, $time));
    }

    public function test_uri_names_the_issuer_and_account(): void
    {
        $uri = Totp::uri(self::SECRET, 'jo@example.com', 'AfroISO Admin');

        $this->assertStringStartsWith('otpauth://totp/AfroISO%20Admin%3Ajo%40example.com?secret='.self::SECRET, $uri);
        $this->assertStringContainsString('issuer=AfroISO%20Admin', $uri);
    }
}

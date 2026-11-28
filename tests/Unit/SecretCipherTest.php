<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\Security\MissingEncryptionKeyException;
use App\Affiliate\Security\SecretCipher;
use PHPUnit\Framework\TestCase;

final class SecretCipherTest extends TestCase
{
    private const KEY = 'dGVzdC1vbmx5LWFmZmlsaWF0ZS1lbmNyeXB0aW9uMDA=';

    public function testEncryptDecryptRoundtrip(): void
    {
        $cipher = new SecretCipher(self::KEY);
        $secret = 'tp_live_abc123_secret_token';

        $payload = $cipher->encrypt($secret);

        self::assertNotSame($secret, $payload);
        self::assertStringNotContainsString('abc123', $payload);
        self::assertSame($secret, $cipher->decrypt($payload));
    }

    public function testPayloadIsNotDeterministic(): void
    {
        $cipher = new SecretCipher(self::KEY);

        self::assertNotSame($cipher->encrypt('x'), $cipher->encrypt('x'));
    }

    public function testTamperedPayloadIsRejected(): void
    {
        $cipher = new SecretCipher(self::KEY);
        $payload = $cipher->encrypt('secret');
        self::assertNotSame('', $payload);
        $parts = explode('.', $payload);
        $ciphertext = $parts[2];
        $parts[2] = ($ciphertext[0] === 'A' ? 'B' : 'A').substr($ciphertext, 1);
        $tampered = implode('.', $parts);

        $this->expectException(\RuntimeException::class);

        $cipher->decrypt($tampered);
    }

    public function testWrongKeyIsRejected(): void
    {
        $cipher = new SecretCipher(self::KEY);
        $payload = $cipher->encrypt('secret');

        self::assertNotSame('', $payload);
        $other = new SecretCipher('dGVzdC1vbmx5LWFmZmlsaWF0ZS1lbmNyeXB0aW9uMDE=');

        $this->expectException(\RuntimeException::class);

        $other->decrypt($payload);
    }

    public function testEmptyKeyFailsClosed(): void
    {
        $this->expectException(MissingEncryptionKeyException::class);

        new SecretCipher('');
    }

    public function testNonBase64OrWrongLengthKeyFailsClosed(): void
    {
        $this->expectException(MissingEncryptionKeyException::class);

        new SecretCipher('tooshort');
    }
}

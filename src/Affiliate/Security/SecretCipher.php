<?php

declare(strict_types=1);

namespace App\Affiliate\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Application-side AES-256-GCM encryption for per-partner credentials.
 *
 * The encryption key is provided through the AFFILIATE_ENCRYPTION_KEY
 * environment variable (base64 of 32 random bytes) and must live outside the
 * database. Ciphertext format: base64(iv).base64(tag).base64(ciphertext).
 *
 * Key rotation: set a new key, then re-save each partner's credentials in the
 * admin UI (values must be re-entered once or restored from a secure backup).
 * Missing key: encryption/decryption throws MissingEncryptionKeyException;
 * the application must fail closed and never store plaintext fallbacks.
 */
final class SecretCipher
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;

    public function __construct(
        #[Autowire(env: 'string:AFFILIATE_ENCRYPTION_KEY')]
        private readonly string $key,
    ) {
        if ($this->key === '') {
            throw new MissingEncryptionKeyException('AFFILIATE_ENCRYPTION_KEY is empty.');
        }

        if (strlen($this->key) !== 44 || base64_decode($this->key, true) === false || strlen((string) base64_decode($this->key, true)) !== 32) {
            throw new MissingEncryptionKeyException('AFFILIATE_ENCRYPTION_KEY must be the base64 of 32 random bytes.');
        }
    }

    public function encrypt(string $plaintext): string
    {
        $key = (string) base64_decode($this->key, true);
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($ciphertext === false || $tag === '' || $tag === '0') {
            throw new \RuntimeException('Could not encrypt affiliate secret.');
        }

        return base64_encode($iv).'.'.base64_encode($tag).'.'.base64_encode($ciphertext);
    }

    public function decrypt(string $payload): string
    {
        $parts = explode('.', $payload);

        if (count($parts) !== 3) {
            throw new \RuntimeException('Invalid encrypted payload.');
        }

        $iv = base64_decode($parts[0], true);
        $tag = base64_decode($parts[1], true);
        $ciphertext = base64_decode($parts[2], true);
        $key = (string) base64_decode($this->key, true);

        if ($iv === false || $tag === false || $ciphertext === false) {
            throw new \RuntimeException('Invalid encrypted payload.');
        }

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plaintext === false) {
            throw new \RuntimeException('Could not decrypt affiliate secret. Check the AFFILIATE_ENCRYPTION_KEY rotation state.');
        }

        return $plaintext;
    }
}

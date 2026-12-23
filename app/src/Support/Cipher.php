<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use SilverStripe\Core\Environment;

/** Encrypts bank data at rest (libsodium secretbox). Key: DATA_ENCRYPTION_KEY, 32 random bytes in base64. */
final class Cipher
{
    public static function isAvailable(): bool
    {
        return self::key() !== null;
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::requireKey()));
    }

    public static function decrypt(string $stored): string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Verschlüsselte Bankdaten sind beschädigt.');
        }
        $plain = sodium_crypto_secretbox_open(
            substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            self::requireKey(),
        );
        if ($plain === false) {
            throw new RuntimeException('Bankdaten lassen sich nicht entschlüsseln. Stimmt DATA_ENCRYPTION_KEY?');
        }

        return $plain;
    }

    private static function requireKey(): string
    {
        return self::key() ?? throw new RuntimeException('DATA_ENCRYPTION_KEY fehlt oder ist ungültig (.env).');
    }

    private static function key(): ?string
    {
        $key = base64_decode((string) Environment::getEnv('DATA_ENCRYPTION_KEY'), true);

        return $key !== false && strlen($key) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES ? $key : null;
    }
}

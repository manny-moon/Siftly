<?php

declare(strict_types=1);

namespace Siftly\Core;

use RuntimeException;

// encrypts stored secrets (imap app passwords) with aes-256-gcm. gcm also catches tampering:
// change one byte and decrypt fails. the key comes from config, or gets generated once into
// storage/app.key, which is git-ignored so it never ends up in the zip
final class Crypto
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';

    public static function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12); // GCM's recommended nonce size; new for every message
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            throw new RuntimeException('Unknown secret format.');
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Secret is damaged.');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Secret could not be decrypted (wrong key or tampered data).');
        }
        return $plaintext;
    }

    // 32 raw bytes
    private static function key(): string
    {
        $configured = (string) config('security.app_key', '');
        if ($configured !== '') {
            if (!preg_match('/^[0-9a-f]{64}$/i', $configured)) {
                throw new RuntimeException('security.app_key must be 64 hex characters.');
            }
            return hex2bin($configured);
        }

        $file = config('app.storage_path') . '/app.key';
        if (!is_file($file)) {
            $written = @file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
            if ($written === false) {
                throw new RuntimeException('Could not create storage/app.key. Make the storage folder writable.');
            }
        }
        $hex = trim((string) file_get_contents($file));
        if (!preg_match('/^[0-9a-f]{64}$/i', $hex)) {
            throw new RuntimeException('storage/app.key is damaged. Delete it to generate a new one (saved inbox passwords will need re-entering).');
        }
        return hex2bin($hex);
    }
}

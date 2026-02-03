<?php

namespace PrestaSafe\EnvBridge\Services;

use Exception;

class EncryptionService
{
    private const CIPHER = 'AES-256-CBC';

    public function encrypt(string $content, string $syncKey): string
    {
        if (empty($content) || empty($syncKey)) {
            throw new Exception('Content and sync key cannot be empty');
        }

        $iv = random_bytes(16);

        $encrypted = openssl_encrypt(
            $content,
            self::CIPHER,
            $syncKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }

        return base64_encode($iv.$encrypted);
    }

    public function decrypt(string $encryptedData, string $syncKey): string
    {
        if (empty($encryptedData) || empty($syncKey)) {
            throw new Exception('Encrypted data and sync key cannot be empty');
        }

        $data = base64_decode($encryptedData, true);

        if ($data === false || strlen($data) < 16) {
            throw new Exception('Invalid encrypted data');
        }

        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);

        $decrypted = openssl_decrypt(
            $encrypted,
            self::CIPHER,
            $syncKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($decrypted === false) {
            throw new Exception('Decryption failed');
        }

        return $decrypted;
    }

    public function hash(string $content): string
    {
        return hash('sha256', $content);
    }
}

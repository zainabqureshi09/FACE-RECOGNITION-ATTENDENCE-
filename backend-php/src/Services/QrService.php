<?php
namespace App\Services;

use App\Config\Database;
use DateTimeImmutable;
use Exception;

class QrService
{
    public static function generateForUser(int $userId): string
    {
        $ttl = (int)($_ENV['QR_TTL_SECONDS'] ?? 60);
        $token = bin2hex(random_bytes(16));
        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expires = $now->modify("+{$ttl} seconds");

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO qr_tokens (user_id, token, expires_at) VALUES (:user_id,:token,:expires_at)');
        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expires->format('Y-m-d H:i:s'),
        ]);

        return self::encryptPayload(['token' => $token]);
    }

    public static function encryptPayload(array $payload): string
    {
        $key = $_ENV['QR_ENCRYPTION_KEY'] ?? 'changemechangemechangemechangeme';
        $iv = random_bytes(16);
        $plaintext = json_encode($payload, JSON_THROW_ON_ERROR);
        $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new Exception('Encryption failed');
        }
        return base64_encode($iv . $cipher);
    }

    public static function decryptPayload(string $ciphertext): array
    {
        $key = $_ENV['QR_ENCRYPTION_KEY'] ?? 'changemechangemechangemechangeme';
        $raw = base64_decode($ciphertext, true);
        if ($raw === false || strlen($raw) < 17) {
            throw new Exception('Invalid cipher text');
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plaintext = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($plaintext === false) {
            throw new Exception('Decryption failed');
        }
        /** @var array $data */
        $data = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
        return $data;
    }
}

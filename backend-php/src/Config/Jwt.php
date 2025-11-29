<?php
namespace App\Config;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Jwt
{
    public static function issueToken(int $userId, string $role): string
    {
        $secret = $_ENV['JWT_SECRET'] ?? 'changeme';
        $issuer = $_ENV['JWT_ISSUER'] ?? 'attendance-system';
        $ttl = (int)($_ENV['JWT_TTL'] ?? 3600);

        $now = time();
        $payload = [
            'iss' => $issuer,
            'iat' => $now,
            'exp' => $now + $ttl,
            'sub' => $userId,
            'role' => $role,
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    public static function verify(string $token): array
    {
        $secret = $_ENV['JWT_SECRET'] ?? 'changeme';
        $decoded = JWT::decode($token, new Key($secret, 'HS256'));
        return (array)$decoded;
    }
}

<?php
namespace App\Middleware;

use App\Config\Jwt;
use Throwable;

class AuthMiddleware
{
    public static function requireAuth(): array
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!str_starts_with($auth, 'Bearer ')) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        $token = substr($auth, 7);
        try {
            return Jwt::verify($token);
        } catch (Throwable $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid token']);
            exit;
        }
    }

    public static function requireAdmin(): array
    {
        $claims = self::requireAuth();
        if (($claims['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
        return $claims;
    }
}

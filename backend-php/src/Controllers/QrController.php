<?php
namespace App\Controllers;

use App\Config\Database;
use App\Middleware\AuthMiddleware;
use App\Services\QrService;
use DateTimeImmutable;
use PDO;
use Throwable;

class QrController
{
    public static function generate(): void
    {
        $claims = AuthMiddleware::requireAuth();
        $userId = (int)($claims['sub'] ?? 0);
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        if (isset($data['user_id']) && ($claims['role'] ?? '') === 'admin') {
            $userId = (int)$data['user_id'];
        }
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid user']);
            return;
        }

        $qrPayload = QrService::generateForUser($userId);
        echo json_encode(['qr' => $qrPayload]);
    }

    public static function validate(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $qr = $data['qr'] ?? '';
        if ($qr === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing qr']);
            return;
        }

        try {
            $payload = QrService::decryptPayload($qr);
            $token = $payload['token'] ?? '';
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid QR']);
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM qr_tokens WHERE token = :token');
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            http_response_code(400);
            echo json_encode(['error' => 'Unknown QR']);
            return;
        }

        if ((int)$row['used'] === 1) {
            http_response_code(400);
            echo json_encode(['error' => 'QR already used']);
            return;
        }

        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($now > new DateTimeImmutable($row['expires_at'], new \DateTimeZone('UTC'))) {
            http_response_code(400);
            echo json_encode(['error' => 'QR expired']);
            return;
        }

        // Mark QR as used and create attendance
        $pdo->beginTransaction();
        $update = $pdo->prepare('UPDATE qr_tokens SET used = 1 WHERE id = :id');
        $update->execute(['id' => $row['id']]);

        $insert = $pdo->prepare('INSERT INTO attendance (user_id, method, date, time, status) VALUES (:user_id,:method,:date,:time,:status)');
        $nowDate = $now->format('Y-m-d');
        $nowTime = $now->format('H:i:s');
        $insert->execute([
            'user_id' => $row['user_id'],
            'method' => 'qr',
            'date' => $nowDate,
            'time' => $nowTime,
            'status' => 'present',
        ]);
        $pdo->commit();

        echo json_encode([
            'message' => 'QR validated and attendance marked',
            'user_id' => (int)$row['user_id'],
            'date' => $nowDate,
            'time' => $nowTime,
        ]);
    }
}

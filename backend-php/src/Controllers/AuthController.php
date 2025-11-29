<?php
namespace App\Controllers;

use App\Config\Database;
use App\Config\Jwt;
use PDO;

class AuthController
{
    public static function signup(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'Email already exists']);
            return;
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name,:email,:hash,:role)');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'hash' => $hash,
            'role' => 'user',
        ]);

        $id = (int)$pdo->lastInsertId();
        $token = Jwt::issueToken($id, 'user');

        echo json_encode(['token' => $token, 'user' => ['id' => $id, 'name' => $name, 'email' => $email, 'role' => 'user']]);
    }

    public static function login(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if ($email === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing credentials']);
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }

        $token = Jwt::issueToken((int)$user['id'], $user['role']);
        unset($user['password_hash']);

        echo json_encode(['token' => $token, 'user' => $user]);
    }
}

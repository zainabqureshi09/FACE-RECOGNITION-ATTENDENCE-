<?php
namespace App\Controllers;

use App\Config\Database;
use PDO;

class UserController
{
    public static function index(): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT id, name, email, role, image_path, created_at FROM users ORDER BY id DESC');
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function store(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $role = $data['role'] ?? 'user';
        $password = $data['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }

        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name,:email,:hash,:role)');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'hash' => $hash,
            'role' => $role,
        ]);

        http_response_code(201);
        echo json_encode(['id' => (int)$pdo->lastInsertId()]);
    }

    public static function update(int $id): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $fields = [];
        $params = ['id' => $id];

        foreach (['name','email','role'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }
        if (isset($data['password']) && $data['password'] !== '') {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        if (!$fields) {
            echo json_encode(['message' => 'Nothing to update']);
            return;
        }

        $sql = 'UPDATE users SET ' . implode(',', $fields) . ' WHERE id = :id';
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['message' => 'Updated']);
    }

    public static function destroy(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        echo json_encode(['message' => 'Deleted']);
    }
}

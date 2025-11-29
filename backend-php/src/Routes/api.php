<?php
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\QrController;
use App\Controllers\AttendanceController;
use App\Middleware\AuthMiddleware;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Basic CORS
header('Access-Control-Allow-Origin: ' . ($_ENV['FRONTEND_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function match_route(string $method, string $path): void
{
    // Auth
    if ($method === 'POST' && $path === '/api/auth/signup') {
        AuthController::signup();
        return;
    }
    if ($method === 'POST' && $path === '/api/auth/login') {
        AuthController::login();
        return;
    }

    // Users (admin)
    if ($path === '/api/users' && $method === 'GET') {
        AuthMiddleware::requireAdmin();
        UserController::index();
        return;
    }
    if ($path === '/api/users' && $method === 'POST') {
        AuthMiddleware::requireAdmin();
        UserController::store();
        return;
    }
    if (preg_match('#^/api/users/(\d+)$#', $path, $m)) {
        $id = (int)$m[1];
        if ($method === 'PUT') {
            AuthMiddleware::requireAdmin();
            UserController::update($id);
            return;
        }
        if ($method === 'DELETE') {
            AuthMiddleware::requireAdmin();
            UserController::destroy($id);
            return;
        }
    }

    // QR
    if ($path === '/api/qr/generate' && $method === 'POST') {
        QrController::generate();
        return;
    }
    if ($path === '/api/qr/validate' && $method === 'POST') {
        QrController::validate();
        return;
    }

    // Attendance
    if ($path === '/api/attendance' && $method === 'GET') {
        AttendanceController::index();
        return;
    }
    if ($path === '/api/attendance/export' && $method === 'GET') {
        AttendanceController::exportCsv();
        return;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
}

match_route($method, $path);

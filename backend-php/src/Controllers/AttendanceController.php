<?php
namespace App\Controllers;

use App\Config\Database;
use App\Middleware\AuthMiddleware;
use PDO;

class AttendanceController
{
    public static function index(): void
    {
        $claims = AuthMiddleware::requireAuth();
        $userIdFilter = $_GET['user_id'] ?? null;
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;
        $method = $_GET['method'] ?? null;
        $status = $_GET['status'] ?? null;

        $params = [];
        $where = ['1=1'];

        if ($userIdFilter) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = (int)$userIdFilter;
        } elseif (($claims['role'] ?? '') !== 'admin') {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = (int)$claims['sub'];
        }
        if ($dateFrom) {
            $where[] = 'a.date >= :date_from';
            $params['date_from'] = $dateFrom;
        }
        if ($dateTo) {
            $where[] = 'a.date <= :date_to';
            $params['date_to'] = $dateTo;
        }
        if ($method) {
            $where[] = 'a.method = :method';
            $params['method'] = $method;
        }
        if ($status) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $sql = 'SELECT a.*, u.name, u.email FROM attendance a JOIN users u ON u.id = a.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.date DESC, a.time DESC';

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function exportCsv(): void
    {
        $claims = AuthMiddleware::requireAdmin();
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT a.*, u.name, u.email FROM attendance a JOIN users u ON u.id = a.user_id ORDER BY a.date DESC, a.time DESC');

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['id','user_id','name','email','method','date','time','status','created_at']);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['id'],
                $row['user_id'],
                $row['name'],
                $row['email'],
                $row['method'],
                $row['date'],
                $row['time'],
                $row['status'],
                $row['created_at'],
            ]);
        }
        fclose($out);
    }
}

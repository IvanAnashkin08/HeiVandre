<?php

namespace Controllers;

use Helpers\Response;
use PDO;

class LogController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function index(): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);

        $stmt = $this->pdo->query("
            SELECT h.id, h.order_id, h.status, h.comment, h.created_at,
                   u.full_name AS changed_by_name
            FROM order_status_history h
            LEFT JOIN users u ON u.id = h.changed_by
            ORDER BY h.created_at DESC
            LIMIT 200
        ");
        Response::success($stmt->fetchAll(), 'Журнал действий получен');
    }
}
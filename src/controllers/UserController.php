<?php

namespace Controllers;

use Helpers\Response;
use PDO;

class UserController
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
            SELECT id, role_id, email, full_name, phone, created_at
            FROM users
            ORDER BY id ASC
        ");
        Response::success($stmt->fetchAll(), 'Список пользователей получен');
    }
}
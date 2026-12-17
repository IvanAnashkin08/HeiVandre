<?php

namespace Middleware;

use Helpers\Response;
use PDO;

class AuthMiddleware
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function authenticate(bool $requireAdmin = false): array
    {
        $token = null;
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (isset($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $m)) {
                $token = $m[1];
            }
        }
        if (!$token && isset($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
            $token = $m[1];
        }

        if (!$token) {
            Response::error('Требуется авторизация (отсутствует токен)', 401);
        }

        $stmt = $this->pdo->prepare("SELECT id, role_id, email, full_name, phone FROM users WHERE api_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('Недействительный токен', 401);
        }

        if ($requireAdmin && (int)$user['role_id'] !== 1) {
            Response::error('Доступ запрещён. Требуются права администратора', 403);
        }

        return $user;
    }
}
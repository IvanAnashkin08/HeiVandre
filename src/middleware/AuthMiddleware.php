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
        $headers = getallheaders();
        $token = null;

        if (isset($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
            $token = $matches[1];
        }

        if (!$token) {
            Response::error('Требуется авторизация (отсутствует токен)', 401);
        }

   
        $stmt = $this->pdo->prepare("SELECT id, role_id FROM users WHERE api_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('Недействительный токен', 401);
        }

        
        if ($requireAdmin && (int)$user['role_id'] !== 1) {
            Response::error('Доступ запрещен. Требуются права администратора', 403);
        }

        return $user;
    }
}
<?php

namespace Controllers;

use Helpers\Response;
use PDO;

class AuthController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function register(array $data): void
    {
        $emailRaw = $data['email'] ?? '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $fullName = is_string($data['full_name'] ?? null) ? trim($data['full_name']) : '';
        $phone = is_string($data['phone'] ?? null) ? trim($data['phone']) : '';

        $email = is_string($emailRaw) ? filter_var($emailRaw, FILTER_VALIDATE_EMAIL) : false;

        $errors = [];
        if (!$email) $errors['email'] = 'Некорректный email';
        if (strlen($password) < 6) $errors['password'] = 'Пароль должен быть от 6 символов';
        if (strlen($fullName) < 2) $errors['full_name'] = 'Имя минимум 2 символа';

        $digits = preg_replace('/\D/', '', $phone);
        if ($phone === '') {
            $errors['phone'] = 'Телефон обязателен';
        } elseif (!preg_match('/^[0-9+\-\s()]+$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors['phone'] = 'Телефон должен содержать 10–15 цифр';
        }

        if ($errors) {
            Response::error('Ошибка валидации', 422, $errors);
        }

        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            Response::error('Этот email уже зарегистрирован', 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $apiToken = bin2hex(random_bytes(32));

        $stmt = $this->pdo->prepare("
            INSERT INTO users (role_id, email, password_hash, full_name, phone, api_token)
            VALUES (2, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$email, $hash, $fullName, $phone, $apiToken]);

        Response::success([
            'user_id' => (int)$this->pdo->lastInsertId(),
            'role_id' => 2,
            'api_token' => $apiToken
        ], 'Регистрация успешна', 201);
    }

    public function login(array $data): void
    {
        $emailRaw = $data['email'] ?? '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $email = is_string($emailRaw) ? filter_var($emailRaw, FILTER_VALIDATE_EMAIL) : false;

        if (!$email || $password === '') {
            Response::error('Email и пароль обязательны', 400);
        }

        $stmt = $this->pdo->prepare("SELECT id, password_hash, role_id, full_name, phone FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Неверный email или пароль', 401);
        }

        $apiToken = bin2hex(random_bytes(32));
        $stmt = $this->pdo->prepare("UPDATE users SET api_token = ? WHERE id = ?");
        $stmt->execute([$apiToken, $user['id']]);

        Response::success([
            'user_id' => (int)$user['id'],
            'role_id' => (int)$user['role_id'],
            'full_name' => $user['full_name'],
            'phone' => $user['phone'],
            'api_token' => $apiToken
        ], 'Вход выполнен');
    }

    public function logout(): void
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

        if ($token) {
            $stmt = $this->pdo->prepare("UPDATE users SET api_token = NULL WHERE api_token = ?");
            $stmt->execute([$token]);
        }

        Response::success([], 'Вы вышли из системы');
    }

    public function me(): void
    {
        $auth = (new \Middleware\AuthMiddleware())->authenticate(false);
        $stmt = $this->pdo->prepare("SELECT id, role_id, email, full_name, phone, created_at FROM users WHERE id = ?");
        $stmt->execute([$auth['id']]);
        $row = $stmt->fetch();
        if (!$row) Response::error('Пользователь не найден', 404);
        Response::success($row, 'Профиль получен');
    }

    public function updateProfile(array $data): void
    {
        $auth = (new \Middleware\AuthMiddleware())->authenticate(false);

        $fullName = is_string($data['full_name'] ?? null) ? trim($data['full_name']) : '';
        $phone = is_string($data['phone'] ?? null) ? trim($data['phone']) : '';
        $emailRaw = $data['email'] ?? '';
        $email = is_string($emailRaw) ? filter_var($emailRaw, FILTER_VALIDATE_EMAIL) : false;

        $errors = [];
        if (strlen($fullName) < 2) $errors['full_name'] = 'Имя минимум 2 символа';
        if (!$email) $errors['email'] = 'Некорректный email';
        $digits = preg_replace('/\D/', '', $phone);
        if ($phone !== '' && (!preg_match('/^[0-9+\-\s()]+$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15)) {
            $errors['phone'] = 'Телефон должен содержать 10–15 цифр';
        }
        if ($errors) Response::error('Ошибка валидации', 422, $errors);

        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->execute([$email, $auth['id']]);
        if ($stmt->fetch()) Response::error('Email уже занят', 409);

        $stmt = $this->pdo->prepare("UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?");
        $stmt->execute([$fullName, $phone ?: null, $email, $auth['id']]);

        Response::success([], 'Профиль обновлён');
    }
}
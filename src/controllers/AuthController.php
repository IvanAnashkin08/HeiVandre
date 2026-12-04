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
        
        $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? '';
        $fullName = trim($data['full_name'] ?? '');
        $phone = trim($data['phone'] ?? ''); 

       
        $errors = [];
        if (!$email) $errors['email'] = 'Некорректный email';
        if (strlen($password) < 6) $errors['password'] = 'Пароль должен быть от 6 символов';
        if (empty($fullName)) $errors['full_name'] = 'Имя обязательно';
        
       
        if (empty($phone)) {
            $errors['phone'] = 'Телефон обязателен';
        } elseif (!preg_match('/^[0-9\+\-\s\(\)]{10,20}$/', $phone)) {
            $errors['phone'] = 'Некорректный формат телефона';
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
            'user_id' => $this->pdo->lastInsertId(),
            'api_token' => $apiToken
        ], 'Регистрация успешна', 201);
    }
    
    public function login(array $data): void
    {
        $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? '';

        if (!$email || empty($password)) {
            Response::error('Email и пароль обязательны', 400);
        }

        
        $stmt = $this->pdo->prepare("SELECT id, password_hash, role_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Неверный email или пароль', 401); 
        }

       
        $apiToken = bin2hex(random_bytes(32));
        $stmt = $this->pdo->prepare("UPDATE users SET api_token = ? WHERE id = ?");
        $stmt->execute([$apiToken, $user['id']]);

        Response::success([
            'user_id' => $user['id'],
            'role_id' => $user['role_id'],
            'api_token' => $apiToken
        ], 'Вход выполнен');
    }

    
    public function logout(): void
    {
        
        $headers = getallheaders();
        $token = null;
        if (isset($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
            $token = $matches[1];
        }

        
        if ($token) {
            $stmt = $this->pdo->prepare("UPDATE users SET api_token = NULL WHERE api_token = ?");
            $stmt->execute([$token]);
        }
        
        Response::success([], 'Вы вышли из системы');
    }
}
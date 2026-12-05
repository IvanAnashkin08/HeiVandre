<?php

namespace Controllers;

use Helpers\Response;
use PDO;

class CategoryController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function index(): void
    {
        $stmt = $this->pdo->query("SELECT id, name, slug FROM categories ORDER BY name ASC");
        $categories = $stmt->fetchAll();

        Response::success($categories, 'Список категорий получен');
    }
     public function store(array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true); // Только админ
        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        
        if (empty($name) || empty($slug)) Response::error('Нужны name и slug', 422);

        $stmt = $this->pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
        Response::success(['id' => $this->pdo->lastInsertId()], 'Категория создана', 201);
    }

    public function destroy(int $id): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) Response::error('Нельзя удалить категорию с товарами', 400);

        $this->pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        Response::success([], 'Категория удалена');
    }
}
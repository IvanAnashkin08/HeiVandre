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
        Response::success($stmt->fetchAll(), 'Список категорий получен');
    }

    public function store(array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);

        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        $slug = is_string($data['slug'] ?? null) ? trim($data['slug']) : '';

        if (strlen($name) < 2 || $slug === '') {
            Response::error('Нужны name и slug', 422);
        }

        $stmt = $this->pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) Response::error('Категория с таким slug уже существует', 409);

        $stmt = $this->pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
        Response::success(['id' => (int)$this->pdo->lastInsertId()], 'Категория создана', 201);
    }

    public function destroy(int $id): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) Response::error('Нельзя удалить категорию с товарами', 400);

        $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) Response::error('Категория не найдена', 404);

        Response::success([], 'Категория удалена');
    }
}
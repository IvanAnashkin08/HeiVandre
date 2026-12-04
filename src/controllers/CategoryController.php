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
}
<?php

namespace Controllers;

use Helpers\Response;
use PDO;
use Exception;

class ProductController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function index(array $queryParams): void
    {
        $sql = "
            SELECT p.id, p.title, p.description, c.name AS category_name,
                MIN(pv.price) AS min_price,
                SUM(s.quantity - s.reserved) AS available_stock
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN product_variants pv ON p.id = pv.product_id
            JOIN stocks s ON pv.id = s.variant_id
            WHERE p.is_archived = 0
        ";
        $where = [];
        $params = [];

        if (!empty($queryParams['category_id'])) {
            $where[] = "p.category_id = ?";
            $params[] = (int)$queryParams['category_id'];
        }
        if (!empty($queryParams['search']) && is_string($queryParams['search'])) {
            $where[] = "p.title LIKE ?";
            $params[] = '%' . $queryParams['search'] . '%';
        }
        if ($where) $sql .= " AND " . implode(" AND ", $where);

        $sql .= " GROUP BY p.id ";

        $sort = $queryParams['sort'] ?? 'id_desc'; 
        switch ($sort) {
            case 'price_asc': $sql .= " ORDER BY min_price ASC"; break;
            case 'price_desc': $sql .= " ORDER BY min_price DESC"; break;
            case 'name_asc': $sql .= " ORDER BY p.title ASC"; break;
            default: $sql .= " ORDER BY p.id DESC"; break;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        Response::success($stmt->fetchAll(), 'Список товаров получен');
    }

    public function show(int $id): void
    {
        $stmt = $this->pdo->prepare("
            SELECT p.id, p.title, p.description, c.name AS category_name, c.id AS category_id
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = ? AND p.is_archived = 0
        ");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) Response::error('Товар не найден', 404);

        $stmt = $this->pdo->prepare("
            SELECT pv.id AS variant_id, pv.sku, pv.title AS variant_title, pv.price,
                s.quantity, s.reserved, (s.quantity - s.reserved) AS available
            FROM product_variants pv
            JOIN stocks s ON pv.id = s.variant_id
            WHERE pv.product_id = ?
        ");
        $stmt->execute([$id]);
        $product['variants'] = $stmt->fetchAll();

        Response::success($product, 'Информация о товаре получена');
    }

    public function store(array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);
        
        $catId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $sku = is_string($data['sku'] ?? null) ? trim($data['sku']) : '';
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
        $variantTitle = is_string($data['variant_title'] ?? null) ? trim($data['variant_title']) : 'Стандарт';

        if (!$catId || $catId <= 0 || empty($title) || empty($sku) || $price === false || $price < 0 || $quantity === false || $quantity < 0) {
            Response::error('Некорректные данные. Требуются: category_id, title, sku, price, quantity (>=0)', 422);
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO products (category_id, title, description) VALUES (?, ?, ?)");
            $stmt->execute([$catId, $title, $data['description'] ?? null]);
            $productId = $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare("INSERT INTO product_variants (product_id, sku, title, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$productId, $sku, $variantTitle, $price]);
            $variantId = $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare("INSERT INTO stocks (variant_id, quantity, reserved) VALUES (?, ?, 0)");
            $stmt->execute([$variantId, $quantity]);

            $this->pdo->commit();
            Response::success(['product_id' => $productId, 'variant_id' => $variantId], 'Товар успешно создан', 201);
        } catch (Exception $e) {
            $this->pdo->rollBack();
            Response::error('Ошибка БД: ' . $e->getMessage(), 400);
        }
    }

    public function update(int $productId, array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);
        
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : null;
        if ($title !== null && empty($title)) Response::error('Название не может быть пустым', 422);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM products WHERE id = ? AND is_archived = 0 FOR UPDATE");
            $stmt->execute([$productId]);
            if (!$stmt->fetch()) throw new Exception("Товар не найден", 404);

            if ($title !== null) {
                $stmt = $this->pdo->prepare("UPDATE products SET title = ?, description = ? WHERE id = ?");
                $stmt->execute([$title, $data['description'] ?? null, $productId]);
            }
            $this->pdo->commit();
            Response::success([], 'Товар обновлен');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            Response::error($e->getMessage(), (int)$e->getCode() ?: 400);
        }
    }

    public function delete(int $productId): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);
        
        $stmt = $this->pdo->prepare("UPDATE products SET is_archived = 1 WHERE id = ? AND is_archived = 0");
        $stmt->execute([$productId]);
        
        if ($stmt->rowCount() === 0) Response::error('Товар не найден или уже в архиве', 404);
        Response::success([], 'Товар перемещен в архив');
    }

    public function updateStock(array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);
        
        $variantId = filter_var($data['variant_id'] ?? null, FILTER_VALIDATE_INT);
        $newQuantity = $data['quantity'] ?? null;

        if (!$variantId || $variantId <= 0 || filter_var($newQuantity, FILTER_VALIDATE_INT) === false || (int)$newQuantity < 0) {
            Response::error('Некорректный variant_id или quantity (должно быть целым числом >= 0)', 422);
        }

        $checkStmt = $this->pdo->prepare("SELECT variant_id FROM stocks WHERE variant_id = ?");
        $checkStmt->execute([$variantId]);
        if (!$checkStmt->fetch()) {
            Response::error('Позиция (вариант) с таким ID не найдена', 404);
        }

        $stmt = $this->pdo->prepare("UPDATE stocks SET quantity = ? WHERE variant_id = ?");
        $stmt->execute([(int)$newQuantity, $variantId]);
        
        Response::success([], 'Остаток обновлен');
    }
}
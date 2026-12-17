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
            SELECT p.id, p.title, p.description, p.category_id, c.name AS category_name,
                   MIN(pv.price) AS min_price,
                   SUM(s.quantity - s.reserved) AS available_stock,
                   p.is_archived
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN product_variants pv ON p.id = pv.product_id
            JOIN stocks s ON pv.id = s.variant_id
            WHERE 1=1
        ";
        $where = [];
        $params = [];

        if (($queryParams['include_archived'] ?? '') !== '1') {
            $where[] = "p.is_archived = 0";
        }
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

        if (($queryParams['in_stock'] ?? '') === '1') {
            $sql .= " HAVING SUM(s.quantity - s.reserved) > 0 ";
        }

        $sort = $queryParams['sort'] ?? 'id_desc';
        switch ($sort) {
            case 'price_asc':  $sql .= " ORDER BY min_price ASC";  break;
            case 'price_desc': $sql .= " ORDER BY min_price DESC"; break;
            case 'name_asc':   $sql .= " ORDER BY p.title ASC";    break;
            default:           $sql .= " ORDER BY p.id DESC";      break;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        if ($products) {
            $ids = array_map(fn($p) => (int)$p['id'], $products);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $vStmt = $this->pdo->prepare("
                SELECT pv.id AS variant_id, pv.product_id, pv.sku, pv.title, pv.price,
                       s.quantity, s.reserved, (s.quantity - s.reserved) AS available
                FROM product_variants pv
                JOIN stocks s ON pv.id = s.variant_id
                WHERE pv.product_id IN ($in)
                ORDER BY pv.id
            ");
            $vStmt->execute($ids);
            $byProduct = [];
            foreach ($vStmt->fetchAll() as $v) {
                $byProduct[(int)$v['product_id']][] = $v;
            }
            foreach ($products as &$p) {
                $p['variants'] = $byProduct[(int)$p['id']] ?? [];
            }
            unset($p);
        }

        Response::success($products, 'Список товаров получен');
    }

    public function show(int $id): void
    {
        $stmt = $this->pdo->prepare("
            SELECT p.id, p.title, p.description, c.name AS category_name, c.id AS category_id,
                   p.is_archived
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            Response::error('Товар не найден', 404);
        }

        $stmt = $this->pdo->prepare("
            SELECT pv.id AS variant_id, pv.sku, pv.title, pv.price,
                   s.quantity, s.reserved, (s.quantity - s.reserved) AS available
            FROM product_variants pv
            JOIN stocks s ON pv.id = s.variant_id
            WHERE pv.product_id = ?
            ORDER BY pv.id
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
        $description = is_string($data['description'] ?? null) ? $data['description'] : null;

        if (!$catId || $catId <= 0 || empty($title) || empty($sku)
            || $price === false || $price < 0
            || $quantity === false || $quantity < 0) {
            Response::error('Некорректные данные. Требуются: category_id, title, sku, price, quantity (>=0)', 422);
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO products (category_id, title, description) VALUES (?, ?, ?)");
            $stmt->execute([$catId, $title, $description]);
            $productId = (int)$this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare("INSERT INTO product_variants (product_id, sku, title, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$productId, $sku, $variantTitle, $price]);
            $variantId = (int)$this->pdo->lastInsertId();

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
            $stmt = $this->pdo->prepare("SELECT id FROM products WHERE id = ? FOR UPDATE");
            $stmt->execute([$productId]);
            if (!$stmt->fetch()) throw new Exception("Товар не найден", 404);

            $fields = [];
            $params = [];
            if ($title !== null) { $fields[] = "title = ?"; $params[] = $title; }
            if (array_key_exists('description', $data)) {
                $fields[] = "description = ?";
                $params[] = is_string($data['description']) ? $data['description'] : null;
            }
            if (!empty($data['category_id'])) {
                $fields[] = "category_id = ?";
                $params[] = (int)$data['category_id'];
            }
            if (array_key_exists('is_archived', $data)) {
                $fields[] = "is_archived = ?";
                $params[] = (int)$data['is_archived'] ? 1 : 0;
            }

            if ($fields) {
                $params[] = $productId;
                $stmt = $this->pdo->prepare("UPDATE products SET " . implode(', ', $fields) . " WHERE id = ?");
                $stmt->execute($params);
            }

            $this->pdo->commit();
            Response::success([], 'Товар обновлён');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            $code = $e->getCode();
            if ($code < 400 || $code > 599) $code = 400;
            Response::error($e->getMessage(), $code);
        }
    }

    public function delete(int $productId): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);

        $stmt = $this->pdo->prepare("UPDATE products SET is_archived = 1 WHERE id = ? AND is_archived = 0");
        $stmt->execute([$productId]);

        if ($stmt->rowCount() === 0) Response::error('Товар не найден или уже в архиве', 404);
        Response::success([], 'Товар перемещён в архив');
    }

    public function updateStock(array $data): void
    {
        (new \Middleware\AuthMiddleware())->authenticate(true);

        $variantId = filter_var($data['variant_id'] ?? null, FILTER_VALIDATE_INT);
        $newQuantity = $data['quantity'] ?? null;

        if (!$variantId || $variantId <= 0
            || filter_var($newQuantity, FILTER_VALIDATE_INT) === false
            || (int)$newQuantity < 0) {
            Response::error('Некорректный variant_id или quantity (должно быть целым числом >= 0)', 422);
        }

        $checkStmt = $this->pdo->prepare("SELECT variant_id FROM stocks WHERE variant_id = ?");
        $checkStmt->execute([$variantId]);
        if (!$checkStmt->fetch()) {
            Response::error('Позиция (вариант) с таким ID не найдена', 404);
        }

        $stmt = $this->pdo->prepare("UPDATE stocks SET quantity = ? WHERE variant_id = ?");
        $stmt->execute([(int)$newQuantity, $variantId]);

        Response::success([], 'Остаток обновлён');
    }
}
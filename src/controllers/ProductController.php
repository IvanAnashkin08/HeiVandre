<?php

namespace Controllers;

use Helpers\Response;
use PDO;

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
            SELECT 
                p.id, 
                p.title, 
                p.description, 
                c.name AS category_name,
                MIN(pv.price) AS min_price,
                SUM(s.quantity - s.reserved) AS available_stock
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN product_variants pv ON p.id = pv.product_id
            JOIN stocks s ON pv.id = s.variant_id
        ";

        $where = [];
        $params = [];

        
        if (!empty($queryParams['category_id'])) {
            $where[] = "p.category_id = ?";
            $params[] = (int)$queryParams['category_id'];
        }

        if (!empty($queryParams['search'])) {
            $where[] = "p.title LIKE ?";
            $params[] = '%' . $queryParams['search'] . '%';
        }

        
        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        
        $sql .= " GROUP BY p.id ";

       
        $sort = $queryParams['sort'] ?? 'id_desc'; 
        switch ($sort) {
            case 'price_asc':
                $sql .= " ORDER BY min_price ASC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY min_price DESC";
                break;
            case 'name_asc':
                $sql .= " ORDER BY p.title ASC";
                break;
            default:
                $sql .= " ORDER BY p.id DESC";
                break;
        }

        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        Response::success($products, 'Список товаров получен');
    }

    public function show(int $id): void
    {
        
        $stmt = $this->pdo->prepare("
            SELECT p.id, p.title, p.description, c.name AS category_name, c.id AS category_id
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
            SELECT 
                pv.id AS variant_id, 
                pv.sku, 
                pv.title AS variant_title, 
                pv.price,
                s.quantity,
                s.reserved,
                (s.quantity - s.reserved) AS available
            FROM product_variants pv
            JOIN stocks s ON pv.id = s.variant_id
            WHERE pv.product_id = ?
        ");
        $stmt->execute([$id]);
        $product['variants'] = $stmt->fetchAll();

        Response::success($product, 'Информация о товаре получена');
    }
}
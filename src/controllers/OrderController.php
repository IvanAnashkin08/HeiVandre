<?php

namespace Controllers;

use Helpers\Response;
use PDO;
use Exception;

class OrderController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getPDO();
    }

    public function create(array $data): void
    {
        $currentUser = (new \Middleware\AuthMiddleware())->authenticate(false);
        if ((int)$currentUser['role_id'] === 1) {
    Response::error('Администратор не может оформлять заказы. Используйте аккаунт покупателя.', 403);
}

        $customerName = is_string($data['customer_name'] ?? null) ? trim($data['customer_name']) : '';
        $customerPhone = is_string($data['customer_phone'] ?? null) ? trim($data['customer_phone']) : '';
        $customerEmailRaw = is_string($data['customer_email'] ?? null) ? $data['customer_email'] : '';
        $customerEmail = filter_var($customerEmailRaw, FILTER_VALIDATE_EMAIL);
        $deliveryMethod = is_string($data['delivery_method'] ?? null) ? $data['delivery_method'] : '';
        $deliveryAddress = is_string($data['delivery_address'] ?? null) ? trim($data['delivery_address']) : '';
        $items = $data['items'] ?? [];

        $errors = [];
        if (strlen($customerName) < 2) $errors['customer_name'] = 'Имя минимум 2 символа';

        $digits = preg_replace('/\D/', '', $customerPhone);
        if ($customerPhone === '' || !preg_match('/^[0-9+\-\s()]+$/', $customerPhone) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors['customer_phone'] = 'Телефон должен содержать 10–15 цифр';
        }
        if (!$customerEmail) {
            $errors['customer_email'] = 'Некорректный email';
        }
        if (!in_array($deliveryMethod, ['pickup', 'delivery'], true)) {
            $errors['delivery_method'] = 'Способ получения должен быть pickup или delivery';
        }
        if ($deliveryMethod === 'delivery' && $deliveryAddress === '') {
            $errors['delivery_address'] = 'Адрес обязателен для доставки';
        }
        if (empty($items) || !is_array($items)) {
            $errors['items'] = 'Корзина пуста';
        }

        if ($errors) Response::error('Ошибка валидации', 422, $errors);

        $this->pdo->beginTransaction();

        try {
            $totalAmount = 0;
            $orderItemsToInsert = [];

            foreach ($items as $item) {
                if (!is_array($item)) throw new Exception("Элемент корзины должен быть объектом");

                $variantId = filter_var($item['variant_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

                if (!$variantId || $variantId <= 0 || !$quantity || $quantity <= 0) {
                    throw new Exception("Некорректный товар или количество в корзине");
                }

                $stmt = $this->pdo->prepare("
                    SELECT pv.price, s.quantity, s.reserved
                    FROM product_variants pv
                    JOIN stocks s ON pv.id = s.variant_id
                    WHERE pv.id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$variantId]);
                $variant = $stmt->fetch();

                if (!$variant) {
                    throw new Exception("Товар с ID {$variantId} не найден");
                }

                $availableStock = (int)$variant['quantity'] - (int)$variant['reserved'];
                if ($quantity > $availableStock) {
                    throw new Exception("Недостаточно товара на складе (ID: {$variantId}). Доступно: {$availableStock} шт.");
                }

                $price = (float)$variant['price'];
                $totalAmount += $price * $quantity;

                $stmtUpdate = $this->pdo->prepare("UPDATE stocks SET reserved = reserved + ? WHERE variant_id = ?");
                $stmtUpdate->execute([$quantity, $variantId]);

                $orderItemsToInsert[] = [
                    'variant_id' => $variantId,
                    'quantity' => $quantity,
                    'price_at_order' => $price
                ];
            }

            $stmtOrder = $this->pdo->prepare("
                INSERT INTO orders (user_id, status, delivery_method, delivery_address, customer_name, customer_phone, customer_email, total_amount)
                VALUES (?, 'new', ?, ?, ?, ?, ?, ?)
            ");
            $stmtOrder->execute([
                (int)$currentUser['id'],
                $deliveryMethod,
                $deliveryAddress !== '' ? $deliveryAddress : null,
                $customerName,
                $customerPhone,
                $customerEmail,
                $totalAmount
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            $stmtItem = $this->pdo->prepare("
                INSERT INTO order_items (order_id, variant_id, quantity, price_at_order)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($orderItemsToInsert as $oi) {
                $stmtItem->execute([$orderId, $oi['variant_id'], $oi['quantity'], $oi['price_at_order']]);
            }

            $stmtHistory = $this->pdo->prepare("
                INSERT INTO order_status_history (order_id, status, changed_by, comment)
                VALUES (?, 'new', ?, 'Заказ создан клиентом')
            ");
            $stmtHistory->execute([$orderId, (int)$currentUser['id']]);

            $this->pdo->commit();

            Response::success([
                'order_id' => $orderId,
                'total_amount' => $totalAmount,
                'items' => array_map(fn($oi) => [
                    'variant_id' => $oi['variant_id'],
                    'quantity' => $oi['quantity'],
                    'price' => $oi['price_at_order']
                ], $orderItemsToInsert)
            ], 'Заказ успешно создан', 201);

            } catch (Exception $e) {
            $this->pdo->rollBack();
            $msg = $e->getMessage();
            $status = 400;
            if (strpos($msg, 'Недостаточно') !== false) $status = 409;
            if (strpos($msg, 'не найден') !== false) $status = 404;
            Response::error($msg, $status);
        }
    }

    private function returnStockToWarehouse(int $orderId): void
    {
        $stmt = $this->pdo->prepare("SELECT variant_id, quantity FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        $stmtUpdate = $this->pdo->prepare("UPDATE stocks SET reserved = GREATEST(reserved - ?, 0) WHERE variant_id = ?");
        foreach ($items as $item) {
            $stmtUpdate->execute([(int)$item['quantity'], (int)$item['variant_id']]);
        }
    }

    public function cancel(int $orderId): void
    {
        $currentUser = (new \Middleware\AuthMiddleware())->authenticate(false);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT user_id, status FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) throw new Exception("Заказ не найден", 404);
            if ($order['status'] === 'cancelled') throw new Exception("Заказ уже отменён");
            if ($order['status'] === 'completed') throw new Exception("Нельзя отменить завершённый заказ");

            $isAdmin = (int)$currentUser['role_id'] === 1;
            $isOwner = $order['user_id'] !== null && (int)$order['user_id'] === (int)$currentUser['id'];

            if (!$isAdmin && !$isOwner) {
                throw new Exception("Доступ запрещён. Вы можете отменить только свой заказ.", 403);
            }

            $this->returnStockToWarehouse($orderId);

            $stmtOrder = $this->pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $stmtOrder->execute([$orderId]);

            $stmtHistory = $this->pdo->prepare("INSERT INTO order_status_history (order_id, status, changed_by, comment) VALUES (?, 'cancelled', ?, 'Отмена заказа')");
            $stmtHistory->execute([$orderId, (int)$currentUser['id']]);

            $this->pdo->commit();
            Response::success([], 'Заказ успешно отменён, товары возвращены на склад');

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $code = (int)$e->getCode();
            if ($code < 400 || $code > 599) $code = 400;
            Response::error($e->getMessage(), $code);
        }
    }

    public function index(): void
    {
        $user = (new \Middleware\AuthMiddleware())->authenticate(false);

        if ((int)$user['role_id'] === 1) {
            $stmt = $this->pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
        } else {
            $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([(int)$user['id']]);
        }
        $orders = $stmt->fetchAll();

        if ($orders) {
            $ids = array_map(fn($o) => (int)$o['id'], $orders);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $iStmt = $this->pdo->prepare("
                SELECT oi.order_id, oi.variant_id, oi.quantity, oi.price_at_order,
                       pv.title AS variant_title, pv.sku, p.title AS product_title
                FROM order_items oi
                JOIN product_variants pv ON oi.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE oi.order_id IN ($in)
            ");
            $iStmt->execute($ids);
            $byOrder = [];
            foreach ($iStmt->fetchAll() as $it) {
                $byOrder[(int)$it['order_id']][] = $it;
            }
            foreach ($orders as &$o) {
                $o['items'] = $byOrder[(int)$o['id']] ?? [];
            }
            unset($o);
        }

        Response::success($orders, 'Список заказов получен');
    }

    public function show(int $orderId): void
    {
        $user = (new \Middleware\AuthMiddleware())->authenticate(false);

        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) Response::error('Заказ не найден', 404);

        $isAdmin = (int)$user['role_id'] === 1;
        $isOwner = $order['user_id'] !== null && (int)$order['user_id'] === (int)$user['id'];
        if (!$isAdmin && !$isOwner) Response::error('Доступ запрещён', 403);

        $iStmt = $this->pdo->prepare("
            SELECT oi.variant_id, oi.quantity, oi.price_at_order,
                   pv.title AS variant_title, pv.sku, p.title AS product_title
            FROM order_items oi
            JOIN product_variants pv ON oi.variant_id = pv.id
            JOIN products p ON pv.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $iStmt->execute([$orderId]);
        $order['items'] = $iStmt->fetchAll();

        $hStmt = $this->pdo->prepare("
            SELECT h.status, h.comment, h.created_at, u.full_name AS changed_by_name
            FROM order_status_history h
            LEFT JOIN users u ON u.id = h.changed_by
            WHERE h.order_id = ?
            ORDER BY h.created_at ASC
        ");
        $hStmt->execute([$orderId]);
        $order['history'] = $hStmt->fetchAll();

        Response::success($order, 'Заказ получен');
    }

    public function updateStatus(int $orderId, array $data): void
    {
        $admin = (new \Middleware\AuthMiddleware())->authenticate(true);

        $newStatus = is_string($data['status'] ?? null) ? $data['status'] : '';
        $allowedStatuses = ['new', 'processing', 'shipped', 'completed', 'cancelled'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            Response::error('Недопустимый статус. Разрешены: new, processing, shipped, completed, cancelled', 400);
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) throw new Exception("Заказ не найден", 404);
            if ($order['status'] === 'cancelled') {
                throw new Exception("Нельзя изменить статус отменённого заказа");
            }

            if ($newStatus === 'cancelled') {
                $this->returnStockToWarehouse($orderId);
            }

            $stmt = $this->pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $orderId]);

            $stmtHistory = $this->pdo->prepare("INSERT INTO order_status_history (order_id, status, changed_by, comment) VALUES (?, ?, ?, 'Смена статуса админом')");
            $stmtHistory->execute([$orderId, $newStatus, (int)$admin['id']]);

            $this->pdo->commit();
            Response::success([], 'Статус обновлён');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            $code = (int)$e->getCode();
            if ($code < 400 || $code > 599) $code = 400;
            Response::error($e->getMessage(), $code);
        }
    }
}
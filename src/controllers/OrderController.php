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
      
        $customerName = trim($data['customer_name'] ?? '');
        $customerPhone = trim($data['customer_phone'] ?? '');
        $deliveryMethod = $data['delivery_method'] ?? ''; 
        $deliveryAddress = trim($data['delivery_address'] ?? '');
        $items = $data['items'] ?? []; 

        $errors = [];
        if (empty($customerName)) $errors['customer_name'] = 'Имя обязательно';
        if (empty($customerPhone)) $errors['customer_phone'] = 'Телефон обязателен';
        if (!in_array($deliveryMethod, ['pickup', 'delivery'])) {
            $errors['delivery_method'] = 'Способ получения должен быть pickup или delivery';
        }
        if ($deliveryMethod === 'delivery' && empty($deliveryAddress)) {
            $errors['delivery_address'] = 'Адрес обязателен для доставки';
        }
        if (empty($items) || !is_array($items)) {
            $errors['items'] = 'Корзина пуста';
        }

        if ($errors) {
            Response::error('Ошибка валидации', 422, $errors);
        }

     
        $this->pdo->beginTransaction();

        try {
            $totalAmount = 0;
            $orderItemsToInsert = [];

            foreach ($items as $item) {
                $variantId = (int)($item['variant_id'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 0);

                if ($variantId <= 0 || $quantity <= 0) {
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

               
                $availableStock = $variant['quantity'] - $variant['reserved'];

              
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

           
            $userId = $this->getUserIdFromToken();

            $stmtOrder = $this->pdo->prepare("
                INSERT INTO orders (user_id, status, delivery_method, delivery_address, customer_name, customer_phone, total_amount)
                VALUES (?, 'new', ?, ?, ?, ?, ?)
            ");
            $stmtOrder->execute([
                $userId, 
                $deliveryMethod, 
                $deliveryAddress ?: null, 
                $customerName, 
                $customerPhone, 
                $totalAmount
            ]);
            $orderId = $this->pdo->lastInsertId();

           
            $stmtItem = $this->pdo->prepare("
                INSERT INTO order_items (order_id, variant_id, quantity, price_at_order) 
                VALUES (?, ?, ?, ?)
            ");
            foreach ($orderItemsToInsert as $oi) {
                $stmtItem->execute([$orderId, $oi['variant_id'], $oi['quantity'], $oi['price_at_order']]);
            }

            
            $stmtHistory = $this->pdo->prepare("
                INSERT INTO order_status_history (order_id, status, comment) 
                VALUES (?, 'new', 'Заказ создан клиентом')
            ");
            $stmtHistory->execute([$orderId]);

         
            $this->pdo->commit();

            Response::success([
                'order_id' => $orderId,
                'total_amount' => $totalAmount
            ], 'Заказ успешно создан', 201);

        } catch (Exception $e) {
            
            $this->pdo->rollBack();
            
           
            $status = strpos($e->getMessage(), 'Недостаточно') !== false ? 409 : 400;
            
            Response::error($e->getMessage(), $status);
        }
    }

    
    private function getUserIdFromToken(): ?int
    {
        $headers = getallheaders();
        if (isset($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE api_token = ?");
            $stmt->execute([$matches[1]]);
            $user = $stmt->fetch();
            return $user ? (int)$user['id'] : null;
        }
        return null; 
    }
         public function cancel(int $orderId): void
    {
        
        $middleware = new \Middleware\AuthMiddleware();
        $currentUser = $middleware->authenticate(false); 
        $this->pdo->beginTransaction();

        try {
            
            $stmt = $this->pdo->prepare("SELECT user_id, status FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception("Заказ с ID {$orderId} не найден");
            }

           
            $isAdmin = (int)$currentUser['role_id'] === 1;
           
            $isOwner = $order['user_id'] !== null && (int)$order['user_id'] === (int)$currentUser['id'];

            if (!$isAdmin && !$isOwner) {
                throw new Exception("Доступ запрещен. Вы можете отменить только свой заказ.");
            }

           
            if ($order['status'] === 'cancelled') {
                throw new Exception("Этот заказ уже отменен");
            }
            $stmt = $this->pdo->prepare("SELECT variant_id, quantity FROM order_items WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $items = $stmt->fetchAll();

      
            $stmtUpdate = $this->pdo->prepare("UPDATE stocks SET reserved = reserved - ? WHERE variant_id = ?");
            foreach ($items as $item) {
                $stmtUpdate->execute([$item['quantity'], $item['variant_id']]);
            }

          
            $stmtOrder = $this->pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $stmtOrder->execute([$orderId]);

            $stmtHistory = $this->pdo->prepare("
                INSERT INTO order_status_history (order_id, status, comment) 
                VALUES (?, 'cancelled', 'Заказ отменен')
            ");
            $stmtHistory->execute([$orderId]);

          
            $this->pdo->commit();

            Response::success([], 'Заказ успешно отменен, товары возвращены на склад');

        } catch (Exception $e) {
            $this->pdo->rollBack();
           
            $status = strpos($e->getMessage(), 'Доступ запрещен') !== false ? 403 : 400;
            Response::error($e->getMessage(), $status);
        }
    }
        
    public function index(): void
    {
        
        $middleware = new \Middleware\AuthMiddleware();
        $user = $middleware->authenticate(false); 

        if ((int)$user['role_id'] === 1) {
           
            $stmt = $this->pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
        } else {
           
            $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user['id']]);
        }
        
        $orders = $stmt->fetchAll();
        Response::success($orders, 'Список заказов получен');
    }

    
    public function updateStatus(int $orderId, array $data): void
    {
        
        $middleware = new \Middleware\AuthMiddleware();
        $admin = $middleware->authenticate(true);

        $newStatus = $data['status'] ?? '';
        if (empty($newStatus)) {
            Response::error('Не указан новый статус', 400);
        }

        $this->pdo->beginTransaction();
        try {
           
            $stmt = $this->pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $orderId]);

           
            $stmtHistory = $this->pdo->prepare("INSERT INTO order_status_history (order_id, status, changed_by, comment) VALUES (?, ?, ?, 'Статус изменен админом')");
            $stmtHistory->execute([$orderId, $newStatus, $admin['id']]);

            $this->pdo->commit();
            Response::success([], 'Статус заказа обновлен');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            Response::error('Ошибка при обновлении статуса: ' . $e->getMessage(), 500);
        }
    }
    
}

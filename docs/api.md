# Документация API HeiVandre

Все запросы и ответы работают в формате JSON. Базовый URL: `http://localhost:3000/api`

## 1. Аутентификация и пользователи

### 1.1 Регистрация
Создает нового пользователя с ролью `user` (id: 2).
- **Метод:** `POST /api/register`
- **Тело запроса (JSON):**\
``` {"email": "user@example.com", "password": "password", "full_name": "ФИО", "phone": "+79991112233"}```
- **Успешный ответ (201 Created):**\
```{"status": "success","message": "Регистрация успешна","data": { "user_id": 3, "api_token": "a1b2c3d4..." }}```

### 1.2 Вход (Логин)
Возвращает API-токен для доступа к защищенным маршрутам.
-**Метод:** `POST /api/login`
- **Тело запроса (JSON):**\
```{"email": "admin@heivandre.ru", "password": "password"}```
-**Успешный ответ (200 OK):**\
```{"status": "success","message": "Вход выполнен", "data": { "user_id": 1, "role_id": 1, "api_token": "d9f07b5f..." }}```

### 1.3 Выход (Logout)
Аннулирует текущий токен пользователя.
- **Метод:** `POST /api/logout`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Успешный ответ: 200 OK**\
```{"status": "success","message": "Вы вышли из системы","data": { "user_id": 1, "role_id": 1, "api_token": "d9f07b5f..." }}```

## 2. Каталог товаров

### 2.1 Получить все категории
- **Метод:** `GET /api/categories`
- **Успешный ответ (200 OK):**\
Массив объектов категорий (id, name, slug).

### 2.2 Получить список товаров (с фильтрацией)
- **Метод:** `GET /api/products`
- **Query-параметры (опционально):**
search — поиск по названию (например, ?search=рюкзак)
category_id — фильтр по ID категории (например, ?category_id=1)
sort — сортировка: price_asc, price_desc, name_asc (по умолчанию: новые)
- **Успешный ответ (200 OK):** 
Массив товаров с минимальной ценой (min_price) и доступным остатком (available_stock).

### 2.3 Получить карточку товара
- **Метод:** `GET /api/products/{id}`
- **Успешный ответ (200 OK):** 
Объект товара и массив variants (варианты с SKU, ценой, остатком).
- **Ошибки:**
404 Not Found — товар не найден.

### 2.4 Создать категорию (Только Админ)
- **Метод:** `POST /api/categories`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Тело запроса (JSON):**\
```{"name": "Новая категория", "slug": "new-category"}``
- **Успешный ответ (201 Created):** 
Возвращает id созданной категории.

### 2.5 Удалить категорию (Только Админ)
- **Метод:** `DELETE /api/categories/{id}`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Успешный ответ (200 OK).**
- **Ошибки:** 400 Bad Request (если в категории есть товары).

### 2.6 Создать товар (Только Админ)
- **Метод:** `POST /api/products`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Тело запроса:** \
```{"category_id": 1, "title": "Новый товар", "description": "Описание"}``
- **Успешный ответ (201 Created).**

### 2.7 Обновить остатки на складе (Только Админ)
- **Метод:** `PATCH /api/stocks`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Тело запроса:**\ `{"variant_id": 1, "quantity": 50}`
- **Успешный ответ (200 OK).**
- **Ошибки:** 422 Unprocessable Entity (если quantity не целое число или < 0).

## 3. Заказы

### 3.1 Создать заказ
- **Метод:** `POST /api/orders`
- **Тело запроса (JSON):**\
```{"customer_name": "ФИО","customer_phone": "+79991112233","customer_email": "user@example.com","delivery_method": "delivery","delivery_address": "г. Мурманск, ул. Снежная, д. 5","items": [{ "variant_id": 1, "quantity": 2 }]}```
- **Успешный ответ (201 Created):**\
```{"status": "success","message": "Заказ успешно создан","data": { "order_id": 5, "total_amount": 15800 }}```
- **Ошибки:**
422 — ошибки валидации полей.
409 Conflict — недостаточно товара на складе.

### 3.2 Отменить заказ
- **Метод:** `POST /api/orders/{id}/cancel`
- **Заголовки:**  `Authorization: Bearer <api_token>`
- **Успешный ответ (200 OK):** 
Заказ отменен, резервы возвращены на склад.
- **Ошибки:**
400 — заказ уже отменен.
403 — попытка отменить чужой заказ (не имея прав админа).

### 3.3 Список заказов 
Админ видит все заказы. Обычный пользователь — только свои.
- **Метод:** `GET /api/orders`
- **Заголовки:** `Authorization: Bearer <api_token>`
- **Ошибки:**
401 Unauthorized — нет токена или он недействителен.

### 3.4 Смена статуса заказа (Только для админа)
- **Метод:** `PATCH /api/orders/{id}/status`
- **Заголовки:** `Authorization: Bearer <api_token>` 
- **Тело запроса (JSON):**
`{"status": "processing"}`
- **Успешный ответ (200 OK).**
- **Ошибки:**
401 — нет токена.
403 — нет прав администратора.



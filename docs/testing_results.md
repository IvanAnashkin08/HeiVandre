# Результаты проверки API (Postman)

Тестирование проводилось на локальном сервере (`http://localhost:3000`). Ниже приведены основные запросы и их результаты.

## 1. Успешная регистрация пользователя (201 Created)
**Запрос:** `POST /api/register`\
**Результат:** Регистрация успешна.
![Успешная регистрация](screenshots/status_codes/201.png)

## 2. Отказ: Защита от оверселлинга (409 Conflict)
**Запрос:** `POST /api/orders` (попытка купить 2 шт. товара, которого на складе только 1).\
**Результат:** Сервер вернул `409 Conflict` с сообщением *"Недостаточно товара на складе (ID: 3). Доступно: 1 шт."*. Заказ не создан.
![Ошибка остатков](screenshots/status_codes/409.png)

## 3. Отказ: Доступ без токена (401 Unauthorized)
**Запрос:** `GET /api/orders` (без заголовка Authorization).\
**Результат:** `401 Unauthorized`. Сервер вернул *"Требуется авторизация (отсутствует токен)"*.
![Ошибка 401](screenshots/status_codes/401.png)

## 4. Отказ: Проверка ролей (403 Forbidden)
**Запрос:** `POST /api/orders/6/cancel` (с токеном обычного пользователя, пытающегося отменить чужой заказ).\
**Результат:** `403 Forbidden`. Сервер вернул *"Доступ запрещен. Вы можете отменить только свой заказ."*
![Ошибка 403](screenshots/status_codes/403.png)

## 5. Успешная отмена заказа (200 OK)
**Запрос:** `POST /api/orders/8/cancel` (с токеном владельца или админа).\
**Результат:** `200 OK`. Статус изменен на `cancelled`, товары возвращены на склад.
![Успешная отмена](screenshots/status_codes/200.png)

## 6. Обновление статуса заказа (200 OK)
**Запрос:** `PATCH /api/orders/13/status` (с токеном владельца или админа).\
**Результат:** `200 OK`. Статус изменен на `cancelled`, товары возвращены на склад.
![Успешная отмена](screenshots/status_codes/200_patch.png)

## 7. Отказ: Ошибка валидации (400 Bad Request)
**Запрос:** `POST /api/orders`.\
**Результат:** `400 Bad Request`. Количество должно быть положительным целым числом.
![Ошибка 400](screenshots/status_codes/400.png)

## 8. Отказ: Ошибка валидации (422 Unknown Status Code)
**Запрос:** `POST /api/orders`.\
**Результат:** `422 Unknown Status Code`. Некорректный телефон.
![Ошибка 422](screenshots/status_codes/422.png)

## 9. Создание заказа (201 Created)
**Запрос:** `POST /api/orders`.\
**Результат:** `201 Created`. Заказ успешно создан.
![Успешный заказ](screenshots/status_codes/201_2.png)

## Валидация

- Checkout с телефоном `----------`: отказ, 422.
![Отказ](screenshots/validation/phone_1.png)
- Регистрация с телефоном `abc`: отказ, 422.
![Отказ](screenshots/validation/phone_2.png)
- Регистрация с паролем из 1 символа: отказ, 422.
![Ошибка остатков](screenshots/validation/password_1.png)
- Регистрация с email `abc`: отказ, 422.
![Ошибка остатков](screenshots/validation/register_email.png)

# Результаты проверок - Неделя 4

Окружение: Windows, PHP 8, MariaDB, Brave, Postman.
API: `http://localhost:3000/api`
Сайт: `http://localhost:3000/index.php`

Аккаунты:
- админ: admin@heivandre.ru / password
- покупатель: создаётся через регистрацию (user@heivandre.ru / password)

## Каталог

- Товары и категории загружаются из `/api/products` и `/api/categories`.
![Товары](screenshots/pages/catalog/catalogPC2.png)
- Поиск «Термос» оставляет одну карточку.
![Термос](screenshots/pages/catalog/catalogPC1.png)
- Фильтр «В наличии» скрывает товары с нулевым остатком.
![Фильтр](screenshots/pages/catalog/catalog_filter.png)
- Сортировка по цене работает.
![Сортировка](screenshots/pages/catalog/catalog_sort.png)

## Вариант товара

- В каталоге выбран рюкзак «65 литров / Чёрный».
![Выбор](screenshots/scenarios/1/step-1.png)
- По «Подробнее» открывается модалка, в ней выбран тот же объем, цена 9500.
![Подробнее](screenshots/scenarios/1/step-2.png)
- После «Добавить в корзину» в корзине 65 л и сумма 9500.
![Корзина](screenshots/scenarios/1/step-3.png)
- Заказ и чек содержат тот же вариант.
![Заказ](screenshots/scenarios/1/step-4.png)
![Чек](screenshots/scenarios/1/step-5.png)

## Оформление заказа

- Заказ с самовывозом: 201, есть order_id, total_amount, items.
![Успешное создание](screenshots/status_codes/201_5.png)
- Заказ с доставкой без адреса: 422, ошибка delivery_address.
![Заказ доставкой без адреса](screenshots/status_codes/422_3.png)
- Заказ с доставкой с адресом: 201.
![Заказ доставкой с адресом](screenshots/status_codes/201_6.png)
- Заказ под админом: 403, «Администратор не может оформлять заказы».
![Заказ под админом](screenshots/status_codes/403_3.png)
- Заказ без токена: 401, в интерфейсе заглушка «Требуется вход».
![Нет токена](screenshots/status_codes/401_2.png)

## Остатки и отмена

- Заказ больше остатка: 409, остаток не изменился.
![Ошибка остатка](screenshots/status_codes/409.png)
- Отмена заказа покупателем: 200, статус cancelled, reserved вернулся.
![Успешная отмена](screenshots/status_codes/200_2.png)
- Повторная отмена: 400, «Заказ уже отменён».
![Повторная отмена](screenshots/status_codes/400_1.png)
- Смена статуса админом: 200, запись в журнале.
![Смена статуса](screenshots/status_codes/200_patch.png)

## Безопасность заказов

- Покупатель в `GET /api/orders` видит только свои заказы.
![Заказы покупателя](screenshots/status_codes/200_get.png)
- Админ видит все заказы.
![Все заказы](screenshots/status_codes/200_get_2.png)
- Чужой заказ (`GET /api/orders/{id}`) под покупателем: 403.
![Доступ запрещен](screenshots/status_codes/403_4.png)
- Отмена чужого заказа: 403.
![Отмена чужого заказа](screenshots/status_codes/403.png)
- Подмена price в запросе: итог считается по цене из product_variants.
![Подмена](screenshots/status_codes/201_7.png)
- Два параллельных заказа последней единицы: один 201, второй 409.
![Ошибка остатков](screenshots/status_codes/409_1.png)

## Админка

- Вход админом ведёт в admin.php.
- Заход в account.php под админом перенаправляет в admin.php.
- Вкладки «Товары и остатки», «Категории», «Заказы», «Пользователи», «Журнал» загружаются из API.
![API](screenshots/pages/admin/api_demo.png)
- Создание товара, смена остатка, архивация работают.
![Тест](screenshots/pages/admin/test.png)
- Смена статуса заказа работает, запись попадает в журнал.
![Смена статуса](screenshots/pages/admin/status.png)

## Доступ и роли

- `/admin.php` под покупателем показывает заглушку 404.
![Заглушка](screenshots/pages/error/404.png)
- `/api/users`, `/api/logs`, создание товара, смена статуса и склада под покупателем: 403.
![Доступ запрещен](screenshots/status_codes/403_5.png)
- `GET /api/me` и `POST /api/orders` без токена: 401.
![Нет токена](screenshots/pages/error/token_not_found.png)

## XSS и секреты
CSRF для API не применим: авторизация идёт по Bearer-токену в заголовке, а не по cookie, поэтому браузер не отправляет его автоматически в сторонних запросах.

- Товар с названием `<script>alert(1)</script>` выводится как текст, скрипт не выполняется.
![Скрипт не выполнен](screenshots/pages/catalog/xss-protected.png)
- В localStorage хранится только токен и профиль без пароля.
![Без пароля](screenshots/pages/login/no_password.png)
- `.env` не в репозитории, есть только `.env.example`.
- Пароли в БД хранятся через password_hash.
![Таблица в БД](screenshots/database/password_hash.png)


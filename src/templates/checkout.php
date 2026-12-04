<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Оформление заказа | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body>

  <div class="dialog-container">
    <h1>Оформление заказа</h1>

    <form action="" method="POST">
      <h3>Контактные данные</h3>
      <input class="input-field" type="text" name="name" placeholder="ФИО" required><br><br>
      <input class="input-field" type="tel" name="phone" placeholder="Телефон" required><br><br>
      <input class="input-field" type="email" name="email" placeholder="Email" required><br><br>

      <h3>Способ получения</h3>
      <label class="option-row">
        <input type="radio" name="delivery_method" value="pickup">
        <span>Самовывоз</span>
      </label>
      <label class="option-row">
        <input type="radio" name="delivery_method" value="delivery">
        <span>Доставка</span>
      </label><br>

      <input class="input-field" type="text" name="address" placeholder="Адрес доставки"><br><br>

      <h3>Состав и итог заказа</h3>
      <div class="card-box">
        <p>Список позиций</p>
        <div class="price-tag">Итого: 0 ₽</div>
      </div><br>

      <label class="option-row">
        <input type="checkbox" name="policy" required>
        <span>Согласен с <a href="policy.php">Политикой конфиденциальности</a> и <a href="paymentConditions.php">Условиями оплаты</a>.</span>
      </label><br>

      <a href="confirm.php" class="btn-primary">Подтвердить заказ</a> 
      <a class="btn-secondary" href="index.php">назад на сайт</a> <!-- Replace with <button>-->

    </form>
  </div>

</body>
</html>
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

  <nav class="nav">
    <h1><a href="index.php">HeiVandre</a></h1>
    <a href="cart.php"><img src="/assets/img/icons/free-icon-basket-7087821.png" alt="Корзина"></a>
    <a href="register.php">&nbsp;&nbsp;Регистрация&nbsp;&nbsp;</a>
    <a href="login.php">Вход</a>
  </nav>

  <main class="page-container">
    <h1>Оформление заказа</h1>

    <div style="width: 100%; max-width: 640px; margin: 0 auto;">
      <form action="" method="POST" id="checkout-form">
        <h3>Контактные данные</h3>
        <input class="input-field" type="text" name="name" placeholder="ФИО" required style="width: 100%; margin-bottom: 15px;"><br>
        <input class="input-field" type="tel" name="phone" placeholder="Телефон" required style="width: 100%; margin-bottom: 15px;"><br>
        <input class="input-field" type="email" name="email" placeholder="Email" required style="width: 100%; margin-bottom: 15px;"><br>

        <h3>Способ получения</h3>
        <label class="option-row">
          <input type="radio" name="delivery_method" value="pickup" required>
          <span>Самовывоз</span>
        </label>
        <label class="option-row">
          <input type="radio" name="delivery_method" value="delivery">
          <span>Доставка</span>
        </label><br>

        <input class="input-field" type="text" name="address" id="address-input" placeholder="Адрес доставки" style="display: none; width: 100%; margin-bottom: 15px;"><br>

        <h3>Состав и итог заказа</h3>
        <div class="card-box" id="order-summary">
         
        </div><br>

        <label class="option-row">
          <input type="checkbox" name="policy" required>
          <span>Согласен с <a href="policy.php">Политикой конфиденциальности</a> и <a href="paymentConditions.php">Условиями оплаты</a>.</span>
        </label><br>

        <button type="submit" class="btn-primary" id="submit-btn" style="width: 100%; margin-bottom: 15px;">Подтвердить заказ</button> 
        
      </form>
    </div>
  </main>

  <footer class="footer">
    <div class="content">
      <h3>Контент</h3>
      <a href="catalog.php">Каталог</a> <a href="cart.php">Корзина</a>
      <a href="account.php">Личный кабинет</a>
    </div>
    <div class="reference">
      <h3>Справка</h3>
      <a href="paymentConditions.php">Условия оплаты</a> <a href="policy.php">Политика конфидециальности</a>
    </div>
    <div class="company">
      <h3>Компания</h3>
      <a href="about.php">О нас</a> <a href="contacts.php">Контакт</a>
    </div>
  </footer>

  <script type="module" src="/assets/js/checkout.js"></script>
  <script type="module" src="/assets/js/modals.js"></script>
</body>
</html>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Корзина | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body>

 <nav class="nav">
    <h1><a href="index.php">HeiVandre</a></h1>
    <a href="cart.php"><img src="/assets/img/icons/free-icon-basket-7087821.png"></a>
    <a href="register.php">&nbsp;&nbsp;Регистрация&nbsp;&nbsp;</a>
    <a href="login.php">Вход</a>
  </nav>


  <main class="page-container">
    <h1>Корзина</h1>

    <div class="two-col-layout">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Товар</th>
              <th>Цена</th>
              <th>Количество</th>
              <th>Стоимость</th>
              <th>Удалить</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Название товара</td>
              <td>0 ₽</td>
              <td>
                <div class="qty-controls">
                  <button class="btn-secondary" type="button">-</button>
                  <span>1</span>
                  <button class="btn-secondary" type="button">+</button>
                </div>
              </td>
              <td>0 ₽</td>
              <td><button class="btn-secondary" type="button">✕</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <aside class="card-box">
        <h3>Итого</h3>
        <p>Позиций: 0</p>
        <div class="price-tag">0 ₽</div>
        <a href="checkout.php" class="btn-primary">Перейти к оформлению</a>
      </aside>
    </div>
  </main>

  <footer class = "footer">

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
    <a href="about.php" >О нас</a> <a href="contacts.php">Контакт</a>
    </div>

</body>
</html>

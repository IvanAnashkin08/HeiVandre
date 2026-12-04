<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Каталог | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body>

 <nav class="nav">
    <h1><a href="index.php">HeiVandre</a></h1>
    <a href="cart.html"><img src="/assets/img/icons/free-icon-basket-7087821.png"></a>
    <a href="register.php">&nbsp;&nbsp;Регистрация&nbsp;&nbsp;</a>
    <a href="login.php">Вход</a>
  </nav>

  <!--dialogs-->


  <dialog id="register">
    <button id ="closeRegister">Назад</button>

  </dialog>

  <dialog id="login">
    <button id ="closeLogin">Назад</button>

  </dialog>

  <dialog id="about">
    <button id ="closeAbout">Назад</button>

  </dialog>

  <dialog id="contacts">
    <button id ="closeContacts">Назад</button>

  </dialog>

  <dialog id="details">
    <button id ="closeDetails">Назад</button>

  </dialog>

  <dialog id="payment-conditions">
    <button id ="closePayment_conditions">Назад</button>

  </dialog>

  <dialog id="policy">
    <button id ="closePolicy">Назад</button>

  </dialog>


  <main class="page-container">
    <h1>Каталог</h1>

    <div class="category-bar">
      <button class="btn-primary">Все категории</button>
    </div>

    <form class="toolbar" action="" method="GET">
      <input class="input-field" type="text" name="search" placeholder="Поиск...">

      <select class="select-field" name="filter">
        <option value="">Фильтр</option>
        <option value="in_stock">В наличии</option>
      </select>

      <select class="select-field" name="sort">
        <option value="">Сортировка</option>
        <option value="price_asc">По возрастанию цены</option>
        <option value="price_desc">По убыванию цены</option>
      </select>

      <button class="btn-primary" type="submit">Применить</button>
    </form>

    <section class="products-grid">
      <article class="card-box">
        <div class="card-img-placeholder">Фото</div>
        <h3>Название товара</h3>
        <p>Краткое описание</p>
        <div class="price-tag">0 ₽</div>
        <div class="stock-badge">Наличие</div>
        <div class="toolbar">
          <a href="product.php" class="btn-secondary">Подробнее</a>
          <a href="cart.php" class="btn-primary">В корзину</a>
        </div>
      </article>
    </section>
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
    <a href="about.html" >О нас</a> <a href="contacts.php">Контакт</a>
    </div>
</footer>

</body>
</html>

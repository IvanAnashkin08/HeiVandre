<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Личный кабинет | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body class="account-page">

  <nav class="nav">
    <h1><a href="index.php">HeiVandre</a></h1>
    <a href="cart.php"><img src="/assets/img/icons/free-icon-basket-7087821.png" alt="Корзина"></a>
    <a href="index.php">&nbsp;&nbsp;Выйти</a>
  </nav>

  <main class="page-container">
    <h1>Личный кабинет</h1>

    <div class="two-col-layout">
      <section>
        <h3>История заказов</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>№ заявки</th>
                <th>Дата</th>
                <th>Состав</th>
                <th>Сумма</th>
                <th>Статус</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>0 ₽</td>
                <td>—</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <aside class="card-box">
        <h3>Профиль</h3>
        <form action="" method="POST">
          <input class="input-field" type="text" name="name" placeholder="ФИО"><br><br>
          <input class="input-field" type="tel" name="phone" placeholder="Телефон"><br><br>
          <input class="input-field" type="email" name="email" placeholder="Email"><br><br>
          <button class="btn-primary" type="submit">Сохранить</button>
        </form>
      </aside>
    </div>
  </main>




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
</footer>

</body>
</html>


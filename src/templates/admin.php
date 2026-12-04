<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Администрирование | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body class="admin-page">

  <nav class="nav">
    <h1>HeiVandre | Администрирование</h1>
    <a href="index.php">На сайт&nbsp;&nbsp;</a>
    <a href="index.php">Выйти</a>
  </nav>

  <main class="page-container">
    <div class="category-bar">
      <a href="#products" class="btn-primary">Товары и остатки</a>
      <a href="#categories" class="btn-secondary">Категории</a>
      <a href="#orders" class="btn-secondary">Заказы</a>
      <a href="#users" class="btn-secondary">Пользователи</a>
      <a href="#logs" class="btn-secondary">Журнал действий</a>
    </div>

    <section id="products" class="card-box">
      <div class="toolbar">
        <h2>Товары и остатки</h2>
        <button class="btn-primary">Добавить товар</button>
      </div>
      <br>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Название</th>
              <th>Категория</th>
              <th>Цена</th>
              <th>Остаток</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>—</td>
              <td>—</td>
              <td>—</td>
              <td>0 ₽</td>
              <td>0</td>
              <td><button class="btn-secondary">Изменить</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section id="categories" class="card-box">
      <h2>Категории</h2>
      <form class="toolbar" action="" method="POST">
        <input class="input-field" type="text" name="category_name" placeholder="Название категории">
        <button class="btn-primary" type="submit">Добавить</button>
      </form>
      <br>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Название</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>—</td>
              <td>—</td>
              <td><button class="btn-secondary">Удалить</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section id="orders" class="card-box">
      <h2>Заказы</h2>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>№ заявки</th>
              <th>Клиент</th>
              <th>Сумма</th>
              <th>Получение</th>
              <th>Статус</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>—</td>
              <td>—</td>
              <td>0 ₽</td>
              <td>—</td>
              <td>
                <select class="select-field">
                  <option>Новый</option>
                  <option>В обработке</option>
                  <option>Выполнен</option>
                  <option>Отменен</option>
                </select>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section id="users" class="card-box">
      <h2>Пользователи</h2>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>ФИО</th>
              <th>Email</th>
              <th>Роль</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>—</td>
              <td>—</td>
              <td>—</td>
              <td>—</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section id="logs" class="card-box">
      <h2>Журнал действий</h2>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Дата и время</th>
              <th>Пользователь</th>
              <th>Действие</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>—</td>
              <td>—</td>
              <td>—</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="company">
      <h3>HeiVandre</h3>
    </div>
  </footer>

</body>
</html>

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
    <a href="#" id="logout-btn" style="color: #FFC0CB;">Выйти</a>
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
                <th>Действия</th> 
              </tr>
            </thead>
            <tbody id="orders-tbody">
             
            </tbody>
          </table>
        </div>
      </section>

      <aside class="card-box">
        <h3>Профиль</h3>
        <form id="profile-form">
          <input class="input-field" type="text" name="name" id="profile-name" placeholder="ФИО"><br><br>
          <input class="input-field" type="tel" name="phone" id="profile-phone" placeholder="Телефон"><br><br>
          <input class="input-field" type="email" name="email" id="profile-email" placeholder="Email"><br><br>
          <button class="btn-primary" type="submit" style="width: 100%;">Сохранить</button>
        </form>
      </aside>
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

  <script type="module" src="/assets/js/modals.js"></script>
  
  <script>
    document.addEventListener('DOMContentLoaded', () => {
        const userStr = localStorage.getItem('heivandre_user');
        if (!userStr) {
            window.location.href = 'index.php';
            return;
        }

        const user = JSON.parse(userStr);

        const nameEl = document.getElementById('profile-name');
        const phoneEl = document.getElementById('profile-phone');
        const emailEl = document.getElementById('profile-email');

        if (nameEl) nameEl.value = user.name || '';
        if (phoneEl) phoneEl.value = user.phone || '';
        if (emailEl) emailEl.value = user.email || '';

   
        function renderOrders() {
            const ordersTbody = document.getElementById('orders-tbody');
            if (!ordersTbody) return;
            const orders = JSON.parse(localStorage.getItem('heivandre_orders')) || [];

            if (orders.length === 0) {
                ordersTbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:gray; padding: 20px;">У вас пока нет оформленных заказов</td></tr>`;
                return;
            }

            ordersTbody.innerHTML = '';
            [...orders].reverse().forEach(order => {
                const tr = document.createElement('tr');
                const statusColor = order.status === 'Отменен' ? 'red' : 'green';
                const cancelBtn = order.status === 'Новый'
                    ? `<button class="btn-secondary cancel-btn" data-id="${order.id}" style="padding: 4px 8px; font-size: 12px;">Отменить</button>`
                    : `—`;

                tr.innerHTML = `
                    <td>№${order.id}</td>
                    <td>${order.date}</td>
                    <td>${order.composition}</td>
                    <td>${order.total} ₽</td>
                    <td><span style="color: ${statusColor}; font-weight: bold;">${order.status}</span></td>
                    <td>${cancelBtn}</td>
                `;
                ordersTbody.appendChild(tr);
            });

            document.querySelectorAll('.cancel-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const orderId = parseInt(e.target.dataset.id);
                    if (!confirm(`Вы уверены, что хотите отменить заказ №${orderId}?`)) return;

                    const allOrders = JSON.parse(localStorage.getItem('heivandre_orders')) || [];
                    const idx = allOrders.findIndex(o => o.id === orderId);
                    if (idx !== -1) {
                        allOrders[idx].status = 'Отменен';
                        localStorage.setItem('heivandre_orders', JSON.stringify(allOrders));
                        renderOrders();
                    }
                });
            });
        }

        renderOrders();

      
        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                localStorage.removeItem('heivandre_user');
                window.location.href = 'index.php';
            });
        }

        const profileForm = document.getElementById('profile-form');
        if (profileForm) {
            profileForm.addEventListener('submit', (e) => {
                e.preventDefault();
                if (!e.isTrusted) return; 

                const nameVal = nameEl.value.trim();
                const phoneVal = phoneEl.value.trim();
                const emailVal = emailEl.value.trim();

                if (nameVal.length < 2) {
                    return alert('Введите корректное ФИО (минимум 2 символа)');
                }
                if (phoneVal) {
                    const digits = phoneVal.replace(/\D/g, '');
                    if (digits.length < 10 || digits.length > 15) {
                        return alert('Телефон должен содержать от 10 до 15 цифр');
                    }
                }
                if (!/^\S+@\S+\.\S+$/.test(emailVal)) {
                    return alert('Введите корректный Email');
                }

                user.name = nameVal;
                user.phone = phoneVal;
                user.email = emailVal;
                localStorage.setItem('heivandre_user', JSON.stringify(user));
                alert('Профиль успешно обновлен!');
            });
        }
    });
  </script>
</body>
</html>
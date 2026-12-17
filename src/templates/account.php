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
                <th>№</th>
                <th>Дата</th>
                <th>Состав</th>
                <th>Сумма</th>
                <th>Статус</th>
                <th>Действия</th>
              </tr>
            </thead>
            <tbody id="orders-tbody"></tbody>
          </table>
        </div>
      </section>

      <aside class="card-box">
        <h3>Профиль</h3>
        <form id="profile-form">
          <input class="input-field" type="text" name="full_name" id="profile-name" placeholder="ФИО"><br><br>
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
  <script type="module">
import { getMe, fetchOrders, cancelOrder, updateMe, logout, getToken, setToken } from '/assets/js/api.js';
import { validateName, validatePhone, validateEmail, escapeHtml } from '/assets/js/validation.js';

const STATUS_LABELS = {
    new: 'Новый',
    processing: 'В обработке',
    shipped: 'Отправлен',
    completed: 'Выполнен',
    cancelled: 'Отменён'
};

document.addEventListener('DOMContentLoaded', async () => {
    if (!getToken()) {
        window.location.href = 'index.php';
        return;
    }

     let user;
    try {
        user = await getMe();
    } catch (_) {
        setToken(null);
        localStorage.removeItem('heivandre_user');
        window.location.href = 'index.php';
        return;
    }

  
    if (Number(user.role_id) === 1) {
        window.location.href = 'admin.php';
        return;
    }

    document.getElementById('profile-name').value = user.full_name || '';
    document.getElementById('profile-phone').value = user.phone || '';
    document.getElementById('profile-email').value = user.email || '';

    async function loadOrders() {
        const tbody = document.getElementById('orders-tbody');
        try {
            const orders = await fetchOrders();

            if (!orders || orders.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:gray; padding: 20px;">У вас пока нет заказов</td></tr>`;
                return;
            }

            tbody.innerHTML = orders.map(order => {
                const itemsStr = (order.items || []).map(i =>
                    `${escapeHtml(i.product_title)} (${escapeHtml(i.variant_title)}) x${i.quantity}`
                ).join(', ');

                const canCancel = order.status === 'new' || order.status === 'processing';
                const label = STATUS_LABELS[order.status] || order.status;
                const color = order.status === 'cancelled' ? 'red' : 'green';

                return `
                <tr>
                    <td>№${order.id}</td>
                    <td>${escapeHtml(order.created_at || '')}</td>
                    <td>${itemsStr}</td>
                    <td>${order.total_amount} ₽</td>
                    <td><span style="color: ${color}; font-weight: bold;">${label}</span></td>
                    <td>
                        ${canCancel
                            ? `<button class="btn-secondary cancel-btn" data-id="${order.id}" style="padding: 4px 8px; font-size: 12px;">Отменить</button>`
                            : '—'}
                    </td>
                </tr>`;
            }).join('');

            document.querySelectorAll('.cancel-btn').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    const id = parseInt(e.target.dataset.id, 10);
                    if (!confirm(`Отменить заказ №${id}?`)) return;
                    try {
                        await cancelOrder(id);
                        await loadOrders();
                    } catch (err) {
                        alert(err.message);
                    }
                });
            });
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="6" style="color:red; text-align:center;">Ошибка загрузки заказов: ${escapeHtml(err.message)}</td></tr>`;
        }
    }

    await loadOrders();

    document.getElementById('logout-btn').addEventListener('click', async (e) => {
        e.preventDefault();
        await logout();
        setToken(null);
        localStorage.removeItem('heivandre_user');
        window.location.href = 'index.php';
    });

    document.getElementById('profile-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const fullName = document.getElementById('profile-name').value.trim();
        const phone = document.getElementById('profile-phone').value.trim();
        const email = document.getElementById('profile-email').value.trim();

        const error = validateName(fullName) || validatePhone(phone, false) || validateEmail(email);
        if (error) { alert(error); return; }

        try {
            await updateMe({ full_name: fullName, phone, email });
            alert('Профиль обновлён');
        } catch (err) {
            alert(err.errors ? Object.values(err.errors).join('\n') : err.message);
        }
    });
});
  </script>
</body>
</html>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Заказ подтвержден | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body>

  <div class="dialog-container">
    <div class="card-box" id="order-receipt">
      <h1>Заказ оформлен</h1>
      <p>Номер заявки: <strong id="res-id">—</strong></p>
      <p>Статус: <strong style="color: green;">Новый</strong></p>
      <p>Клиент: <strong id="res-name">—</strong></p>
      <p>Способ получения: <strong id="res-method">—</strong></p>
      <p id="res-address-row" style="display:none;">Адрес: <strong id="res-address">—</strong></p>

      <h3>Состав заказа</h3>
      <div id="res-items" style="background:#f9f9f9; padding:10px; border-radius:5px; margin-bottom: 15px;"></div>
      <div class="price-tag" id="res-total">Итого: 0 ₽</div>

      <br>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
       
        const orderData = JSON.parse(localStorage.getItem('heivandre_last_order'));
        
      
        if (!orderData) {
            document.getElementById('order-receipt').innerHTML = `
                <h1>Заказ не найден</h1>
                <p>Похоже, вы попали на эту страницу напрямую.</p>
                <br>
                <a href="catalog.php" class="btn-primary">Перейти в каталог</a>
            `;
            return;
        }

        
        document.getElementById('res-id').textContent = `№${orderData.order_id}`;
        document.getElementById('res-name').textContent = orderData.customer_name;
        document.getElementById('res-method').textContent = orderData.delivery_method === 'pickup' ? 'Самовывоз' : 'Доставка';
        
        if (orderData.delivery_method === 'delivery') {
            document.getElementById('res-address-row').style.display = 'block';
            document.getElementById('res-address').textContent = orderData.address;
        }

        
        const itemsHtml = orderData.items.map(item => `
            <div style="display:flex; justify-content: space-between; margin-bottom: 5px; font-size: 14px;">
                <span>${item.title} (${item.variant_title}) x${item.qty}</span>
                <span>${item.price * item.qty} ₽</span>
            </div>
        `).join('');
        document.getElementById('res-items').innerHTML = itemsHtml;
        document.getElementById('res-total').textContent = `Итого: ${orderData.total} ₽`;

        localStorage.removeItem('heivandre_last_order');
    });
  </script>
</body>
</html>
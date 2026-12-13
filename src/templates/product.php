<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Товар | HeiVandre</title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/layout.css">
</head>
<body>
  <div class="dialog-container">
    <div class="product-detail" id="product-container">
      <p style="text-align:center; width:100%">Загрузка данных о товаре...</p>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', async () => {
        
        if (window.self !== window.top || document.getElementById('universal-modal')) return;

        const urlParams = new URLSearchParams(window.location.search);
        const productId = parseInt(urlParams.get('id'));
        if (!productId) return;

        try {
            // Берем данные из твоего же API
            const response = await fetch('/api/products');
            const json = await response.json();
            const products = json.data || json; 

            const product = products.find(p => p.id === productId);
            if (!product) throw new Error('Товар не найден');

           
            document.querySelector('.product-detail').innerHTML = `
                <img src="${product.image || 'https://placehold.co/600x400/cccccc/333333?text=' + encodeURIComponent(product.title)}" style="width: 100%; height: 300px; object-fit: cover; border-radius: 8px;">
                <div>
                    <h1>${product.title}</h1>
                    <div class="price-tag">от ${product.min_price} ₽</div>
                    <div class="stock-badge" style="color: ${product.available_stock > 0 ? 'green' : 'red'}">
                        ${product.available_stock > 0 ? `В наличии: ${product.available_stock} шт.` : 'Нет в наличии'}
                    </div>
                    <p>${product.description}</p>
                    <h3>Характеристики</h3>
                    <table class="data-table">
                        <tbody>
                            ${product.variants.map(v => `
                                <tr><td>${v.title}</td><td>${v.price} ₽ (${v.available} шт.)</td></tr>
                            `).join('')}
                        </tbody>
                    </table>
                    <br>
                    <a href="catalog.php" class="btn-secondary" style="width: 100%; display: block; text-align: center; margin-top: 20px;">Вернуться в каталог</a>
                </div>
            `;
        } catch (e) {
            document.querySelector('.product-detail').innerHTML = `<p style="color:red">Ошибка: ${e.message}</p>`;
        }
    });
</script>
</body>
</html>
</body>
</html>
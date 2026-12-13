import { fetchProducts } from './api.js';
import { addToCart } from './cart.js';

document.addEventListener('DOMContentLoaded', async () => {
    const grid = document.getElementById('featured-grid');
    if (!grid) return; 

    try {
        const allProducts = await fetchProducts();
        
        
        const featuredProducts = allProducts.slice(0, 3); 

        grid.innerHTML = featuredProducts.map(p => `
            <article class="card-box" style="display: flex; flex-direction: column; height: 100%;">
                
                <img src="${p.image}" style="width: 100%; aspect-ratio: 3/2; object-fit: cover; border-radius: 8px; margin-bottom: 15px;">
                
                <h3 style="margin-top: 0; min-height: 2.4em;">${p.title}</h3>
                <p style="flex-grow: 1; margin-bottom: 15px;">${p.description}</p>
                
                <div style="min-height: 40px; margin-bottom: 10px; display: flex; align-items: center;">
                    ${p.variants.length > 1 
                        ? `<select class="select-field" id="variant-${p.id}" style="width: 100%;">
                             ${p.variants.map(v => `<option value="${v.variant_id}" ${v.available === 0 ? 'disabled' : ''}>${v.title} ${v.available === 0 ? '(нет)' : ''}</option>`).join('')}
                           </select>` 
                        : `<input type="hidden" id="variant-${p.id}" value="${p.variants[0].variant_id}">
                           <div style="color: gray; font-size: 14px;">${p.variants[0].title}</div>`}
                </div>
                
                <div class="price-tag" style="margin-bottom: 5px;">от ${p.min_price} ₽</div>
                <div class="stock-badge" style="color: ${p.available_stock > 0 ? 'green' : 'red'}; margin-bottom: 15px;">
                    ${p.available_stock > 0 ? 'В наличии' : 'Нет в наличии'}
                </div>
                
                <div class="toolbar" style="display: flex; gap: 10px; margin-top: auto;">
                    <a href="product.php?id=${p.id}" class="btn-secondary" style="flex: 1; text-align: center; padding: 10px;">Подробнее</a>
                    <button class="btn-primary add-btn" data-id="${p.id}" style="flex: 1; padding: 10px;" ${p.available_stock === 0 ? 'disabled' : ''}>В корзину</button>
                </div>
            </article>
        `).join('');

        document.querySelectorAll('#featured-grid .add-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = parseInt(e.target.dataset.id);
                const product = featuredProducts.find(p => p.id === id);
                const selectEl = document.getElementById(`variant-${id}`);
                const variantId = parseInt(selectEl.value);
                
                const variant = product.variants.find(v => v.variant_id === variantId);
                
                const result = addToCart(product, variant);
                if (result.success) {
                    e.target.textContent = 'Добавлено ✓';
                    setTimeout(() => e.target.textContent = 'В корзину', 1500);
                } else {
                    alert(result.message);
                }
            });
        });

    } catch (e) {
        grid.innerHTML = `<p style="color:red; text-align:center; width:100%">Ошибка загрузки: ${e.message}</p>`;
    }
});
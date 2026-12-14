import { fetchProducts } from './api.js';
import { addToCart } from './cart.js';

let allProducts = [];

document.addEventListener('DOMContentLoaded', async () => {
    const grid = document.querySelector('.products-grid');
    if (!grid) return; 

    grid.innerHTML = '<p style="text-align:center; width:100%">Загрузка каталога...</p>';

    try {
        allProducts = await fetchProducts();
        renderProducts(allProducts);
        setupFilters();
    } catch (e) {
        grid.innerHTML = `<p style="color:red; text-align:center; width:100%">Ошибка загрузки: ${e.message}</p>`;
    }
});

function renderProducts(products) {
    const grid = document.querySelector('.products-grid');
    if (products.length === 0) {
        grid.innerHTML = '<p style="text-align:center; width:100%">Ничего не найдено.</p>';
        return;
    }

    grid.innerHTML = products.map(p => `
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
                ${p.available_stock > 0 ? `В наличии: ${p.available_stock} шт.` : 'Нет в наличии'}
            </div>
            
            <div class="toolbar" style="display: flex; gap: 10px; margin-top: auto;">
                <a href="product.php?id=${p.id}" class="btn-secondary details-btn" data-id="${p.id}" style="flex: 1; text-align: center; padding: 10px;">Подробнее</a>
                <button class="btn-primary add-btn" data-id="${p.id}" style="flex: 1; padding: 10px;" ${p.available_stock === 0 ? 'disabled' : ''}>В корзину</button>
            </div>
        </article>
    `).join('');

    document.querySelectorAll('.select-field').forEach(select => {
        select.addEventListener('change', (e) => {
            const productId = e.target.id.replace('variant-', '');
            const btn = document.querySelector(`.details-btn[data-id="${productId}"]`);
            if (btn) btn.href = `product.php?id=${productId}&variant_id=${e.target.value}`;
        });
    });

  
    document.querySelectorAll('.add-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const id = parseInt(e.target.dataset.id);
            const product = allProducts.find(p => p.id === id);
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
}

function setupFilters() {
    const searchInput = document.querySelector('input[name="search"]');
    const filterSelect = document.querySelector('select[name="filter"]');
    const sortSelect = document.querySelector('select[name="sort"]');
    const form = document.querySelector('form.toolbar');

  
    if (form) form.addEventListener('submit', (e) => e.preventDefault());

    const applyFilters = () => {
        let result = [...allProducts];

        if (searchInput.value) {
            result = result.filter(p => p.title.toLowerCase().includes(searchInput.value.toLowerCase()));
        }
        if (filterSelect.value === 'in_stock') {
            result = result.filter(p => p.available_stock > 0);
        }
        if (sortSelect.value === 'price_asc') result.sort((a, b) => a.min_price - b.min_price);
        if (sortSelect.value === 'price_desc') result.sort((a, b) => b.min_price - a.min_price);

        renderProducts(result);
    };

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (filterSelect) filterSelect.addEventListener('change', applyFilters);
    if (sortSelect) sortSelect.addEventListener('change', applyFilters);
}
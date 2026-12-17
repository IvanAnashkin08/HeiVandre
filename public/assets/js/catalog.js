import { fetchProducts, fetchCategories } from './api.js';
import { addToCart } from './cart.js';
import { escapeHtml, placeholderImage } from './validation.js';

const state = {
    search: '',
    category_id: '',
    in_stock: false,
    sort: ''
};

let allProducts = [];

document.addEventListener('DOMContentLoaded', async () => {
    const grid = document.querySelector('.products-grid');
    if (!grid) return;

    grid.innerHTML = '<p style="text-align:center; width:100%">Загрузка каталога...</p>';

    try {
        await loadCategories();
        await loadProducts();
        setupFilters();
    } catch (e) {
        grid.innerHTML = `<p style="color:red; text-align:center; width:100%">Ошибка загрузки: ${escapeHtml(e.message)}</p>`;
    }
});

async function loadCategories() {
    const bar = document.getElementById('category-bar');
    if (!bar) return;

    try {
        const categories = await fetchCategories();
        bar.innerHTML = `
            <button class="btn-primary" data-cat="">Все категории</button>
            ${categories.map(c => `
                <button class="btn-secondary" data-cat="${c.id}">${escapeHtml(c.name)}</button>
            `).join('')}
        `;

        bar.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', async () => {
                bar.querySelectorAll('button').forEach(b => {
                    b.classList.remove('btn-primary');
                    b.classList.add('btn-secondary');
                });
                btn.classList.remove('btn-secondary');
                btn.classList.add('btn-primary');

                state.category_id = btn.dataset.cat || '';
                await loadProducts();
            });
        });
    } catch (_) {  }
}

async function loadProducts() {
    const grid = document.querySelector('.products-grid');
    if (!grid) return;
    grid.innerHTML = '<p style="text-align:center; width:100%">Загрузка...</p>';

    const query = {};
    if (state.search) query.search = state.search;
    if (state.category_id) query.category_id = state.category_id;
    if (state.in_stock) query.in_stock = 1;
    if (state.sort) query.sort = state.sort;

    try {
        allProducts = await fetchProducts(query);
        renderProducts(allProducts);
    } catch (e) {
        grid.innerHTML = `<p style="color:red; text-align:center; width:100%">Ошибка загрузки: ${escapeHtml(e.message)}</p>`;
    }
}

function renderProducts(products) {
    const grid = document.querySelector('.products-grid');
    if (!grid) return;

    if (products.length === 0) {
        grid.innerHTML = '<p style="text-align:center; width:100%">Ничего не найдено.</p>';
        return;
    }

    grid.innerHTML = products.map(p => {
        const variants = p.variants || [];
        const imgSrc = placeholderImage(p.title);
        const firstVariant = variants.find(v => Number(v.available) > 0) || variants[0];

        return `
        <article class="card-box" style="display: flex; flex-direction: column; height: 100%;">
            <img src="${imgSrc}" alt="${escapeHtml(p.title)}" style="width: 100%; aspect-ratio: 3/2; object-fit: cover; border-radius: 8px; margin-bottom: 15px;">
            <h3 style="margin-top: 0; min-height: 2.4em;">${escapeHtml(p.title)}</h3>
            <p style="flex-grow: 1; margin-bottom: 15px;">${escapeHtml(p.description || '')}</p>

            <div style="min-height: 40px; margin-bottom: 10px; display: flex; align-items: center;">
                ${variants.length > 1
                    ? `<select class="select-field" id="variant-${p.id}" style="width: 100%;">
                         ${variants.map(v => `<option value="${v.variant_id}" ${Number(v.available) === 0 ? 'disabled' : ''}>${escapeHtml(v.title)} — ${v.price} ₽${Number(v.available) === 0 ? ' (нет)' : ''}</option>`).join('')}
                       </select>`
                    : `<input type="hidden" id="variant-${p.id}" value="${firstVariant ? firstVariant.variant_id : ''}">
                       <div style="color: gray; font-size: 14px;">${firstVariant ? escapeHtml(firstVariant.title) : ''}</div>`}
            </div>

            <div class="price-tag" style="margin-bottom: 5px;">от ${p.min_price} ₽</div>
            <div class="stock-badge" style="color: ${Number(p.available_stock) > 0 ? 'green' : 'red'}; margin-bottom: 15px;">
                ${Number(p.available_stock) > 0 ? `В наличии: ${p.available_stock} шт.` : 'Нет в наличии'}
            </div>

            <div class="toolbar" style="display: flex; gap: 10px; margin-top: auto;">
                <a href="product.php?id=${p.id}" class="btn-secondary details-link" data-id="${p.id}" style="flex: 1; text-align: center; padding: 10px;">Подробнее</a>
                <button class="btn-primary add-btn" data-id="${p.id}" style="flex: 1; padding: 10px;" ${Number(p.available_stock) === 0 ? 'disabled' : ''}>В корзину</button>
            </div>
        </article>`;
    }).join('');

    document.querySelectorAll('.products-grid [id^="variant-"]').forEach(el => {
        const id = el.id.replace('variant-', '');
        const link = document.querySelector(`.products-grid .details-link[data-id="${id}"]`);
        if (!link) return;
        const update = () => { link.href = `product.php?id=${id}&variant_id=${el.value}`; };
        update();
        el.addEventListener('change', update);
    });

  
    document.querySelectorAll('.add-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const id = parseInt(e.target.dataset.id, 10);
            const product = allProducts.find(p => p.id === id);
            const selectEl = document.getElementById(`variant-${id}`);
            const variantId = parseInt(selectEl.value, 10);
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

    if (form) form.addEventListener('submit', (e) => {
        e.preventDefault();
        loadProducts();
    });

    let debounce;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            state.search = searchInput.value.trim();
            clearTimeout(debounce);
            debounce = setTimeout(loadProducts, 300);
        });
    }
    if (filterSelect) {
        filterSelect.addEventListener('change', () => {
            state.in_stock = filterSelect.value === 'in_stock';
            loadProducts();
        });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            state.sort = sortSelect.value;
            loadProducts();
        });
    }
}
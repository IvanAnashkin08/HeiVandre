import { fetchProducts } from './api.js';
import { addToCart } from './cart.js';
import { escapeHtml, placeholderImage } from './validation.js';

document.addEventListener('DOMContentLoaded', async () => {
    const grid = document.getElementById('featured-grid');
    if (!grid) return;

    grid.innerHTML = '<p style="text-align:center; width:100%">Загрузка...</p>';

    try {
        const all = await fetchProducts({ sort: 'id_desc' });
        const featured = all.slice(0, 3);

        grid.innerHTML = featured.map(p => {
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

        document.querySelectorAll('#featured-grid [id^="variant-"]').forEach(el => {
            const id = el.id.replace('variant-', '');
            const link = document.querySelector(`#featured-grid .details-link[data-id="${id}"]`);
            if (!link) return;
            const update = () => { link.href = `product.php?id=${id}&variant_id=${el.value}`; };
            update();
            el.addEventListener('change', update);
        });

        document.querySelectorAll('#featured-grid .add-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = parseInt(e.target.dataset.id, 10);
                const product = featured.find(p => p.id === id);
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
    } catch (e) {
        grid.innerHTML = `<p style="color:red; text-align:center; width:100%">Ошибка загрузки: ${escapeHtml(e.message)}</p>`;
    }
});
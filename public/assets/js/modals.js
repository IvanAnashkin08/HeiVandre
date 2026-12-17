import { addToCart } from './cart.js';
import {
    fetchProduct, login, register, getMe, setToken
} from './api.js';
import {
    validateName, validatePhone, validateEmail, validatePassword, escapeHtml, placeholderImage
} from './validation.js';

console.log('modals.js загружен');

window.openModal = null;

document.addEventListener('DOMContentLoaded', () => {
    let modal = document.getElementById('universal-modal');

    if (!modal) {
        modal = document.createElement('dialog');
        modal.id = 'universal-modal';
        modal.className = 'universal-modal';
        modal.innerHTML = `
            <button class="close-modal" aria-label="Закрыть">✕</button>
            <div id="modal-content" class="modal-body"></div>
        `;
        document.body.appendChild(modal);
    }

    const modalContent = document.getElementById('modal-content');

    async function openModal(url) {
        try {
            modalContent.innerHTML = '<p style="text-align:center; padding: 20px;">Загрузка...</p>';
            modal.showModal();

            if (url.includes('product.php')) {
                const urlParams = new URL(url, window.location.origin).searchParams;
                const productId = parseInt(urlParams.get('id'), 10);
                const preselectedVariantId = parseInt(urlParams.get('variant_id'), 10);

                const product = await fetchProduct(productId);
                const variants = product.variants || [];
                const selected =
                    variants.find(v => v.variant_id === preselectedVariantId && Number(v.available) > 0) ||
                    variants.find(v => Number(v.available) > 0) ||
                    variants[0];

                if (!selected) throw new Error('Нет доступных вариантов');

                const imgSrc = placeholderImage(product.title);

                modalContent.innerHTML = `
                    <div class="product-detail">
                        <img src="${imgSrc}" alt="${escapeHtml(product.title)}" style="width: 100%; height: 250px; object-fit: cover; border-radius: 8px;">
                        <div>
                            <h1>${escapeHtml(product.title)}</h1>
                            <p>${escapeHtml(product.description || '')}</p>

                            <h3>Выберите вариант</h3>
                            <select id="modal-variant-select" class="select-field" style="width: 100%; margin-bottom: 15px;">
                                ${variants.map(v => `
                                    <option value="${v.variant_id}" ${v.variant_id === selected.variant_id ? 'selected' : ''} ${Number(v.available) === 0 ? 'disabled' : ''}>
                                        ${escapeHtml(v.title)} (${v.price} ₽) ${Number(v.available) === 0 ? '— нет' : ''}
                                    </option>
                                `).join('')}
                            </select>

                            <div class="price-tag" id="modal-price">${selected.price} ₽</div>
                            <div class="stock-badge" id="modal-stock" style="color: ${Number(selected.available) > 0 ? 'green' : 'red'}; margin-bottom: 15px;">
                                ${Number(selected.available) > 0 ? `В наличии: ${selected.available} шт.` : 'Нет в наличии'}
                            </div>

                            <button class="btn-primary" id="modal-add-btn" style="width: 100%;" ${Number(selected.available) === 0 ? 'disabled' : ''}>
                                ${Number(selected.available) === 0 ? 'Нет в наличии' : 'Добавить в корзину'}
                            </button>
                        </div>
                    </div>
                `;

                const selectEl = document.getElementById('modal-variant-select');
                const priceEl = document.getElementById('modal-price');
                const stockEl = document.getElementById('modal-stock');
                const addBtn = document.getElementById('modal-add-btn');

                const sync = () => {
                    const vid = parseInt(selectEl.value, 10);
                    const v = variants.find(x => x.variant_id === vid) || selected;
                    priceEl.textContent = `${v.price} ₽`;
                    stockEl.textContent = Number(v.available) > 0 ? `В наличии: ${v.available} шт.` : 'Нет в наличии';
                    stockEl.style.color = Number(v.available) > 0 ? 'green' : 'red';
                    addBtn.disabled = Number(v.available) === 0;
                    addBtn.textContent = Number(v.available) === 0 ? 'Нет в наличии' : 'Добавить в корзину';
                };
                selectEl.addEventListener('change', sync);

                addBtn.addEventListener('click', () => {
                    const vid = parseInt(selectEl.value, 10);
                    const v = variants.find(x => x.variant_id === vid);
                    if (!v || Number(v.available) === 0) return;

                    const result = addToCart(product, v);
                    if (result.success) {
                        addBtn.textContent = 'Добавлено ✓';
                        setTimeout(() => addBtn.textContent = 'Добавить в корзину', 1500);
                    } else {
                        alert(result.message);
                    }
                });
                return;
            }

           
            if (url.includes('confirm.php')) {
                const order = JSON.parse(localStorage.getItem('heivandre_last_order'));
                if (!order) throw new Error('Заказ не найден');

                modalContent.innerHTML = `
                    <div style="text-align: center; padding: 10px;">
                        <h1 style="color: #8C583A; margin-bottom: 10px;">Заказ оформлен!</h1>
                        <p>Номер заявки: <strong>№${escapeHtml(order.order_id)}</strong></p>
                        <p>Клиент: <strong>${escapeHtml(order.customer_name)}</strong></p>
                        <p>Способ получения: <strong>${order.delivery_method === 'pickup' ? 'Самовывоз' : 'Доставка'}</strong></p>
                        ${order.delivery_method === 'delivery' ? `<p>Адрес: <strong>${escapeHtml(order.address || '')}</strong></p>` : ''}

                        <h3 style="text-align: left; margin-top: 20px;">Состав заказа</h3>
                        <div style="background: white; padding: 15px; border-radius: 8px; text-align: left; border: 1px solid #E8D5C4; margin-bottom: 15px;">
                            ${(order.items || []).map(i => `
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span>${escapeHtml(i.title)} (${escapeHtml(i.variant_title)}) x${i.qty}</span>
                                    <span>${i.price * i.qty} ₽</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="price-tag" style="text-align: center; font-size: 24px;">Итого: ${order.total} ₽</div>
                    </div>
                `;
                return;
            }

            const res = await fetch(url);
            if (!res.ok) throw new Error('Страница не найдена (404)');
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            doc.querySelectorAll('nav, footer, .footer, script').forEach(el => el.remove());
            modalContent.innerHTML = doc.body.innerHTML;

        } catch (e) {
            modalContent.innerHTML = `<p style="color:red; text-align:center; padding: 20px;">Ошибка: ${escapeHtml(e.message)}</p>`;
        }
    }

    window.openModal = openModal;

    document.body.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href) return;

        const modalPages = ['register', 'login', 'about', 'policy', 'paymentConditions', 'contacts', 'confirm', 'product'];
        if (modalPages.some(page => href.includes(page))) {
            e.preventDefault();
            openModal(href);
        }
    });

    
    document.body.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!form.closest('#universal-modal')) return;
        if (!form.querySelector('input[name="password"]')) return;
        e.preventDefault();

        const nameInput = form.querySelector('input[name="name"]');
        const phoneInput = form.querySelector('input[name="phone_number"]');
        const emailInput = form.querySelector('input[name="email"]');
        const passwordInput = form.querySelector('input[name="password"]');

        const name = nameInput ? nameInput.value.trim() : '';
        const phone = phoneInput ? phoneInput.value.trim() : '';
        const email = emailInput ? emailInput.value.trim() : '';
        const password = passwordInput ? passwordInput.value : '';

        const error =
            (nameInput && validateName(name)) ||
            (phoneInput && validatePhone(phone)) ||
            validateEmail(email) ||
            validatePassword(password);

        if (error) { alert(error); return; }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.textContent = 'Отправка...'; submitBtn.disabled = true; }

        try {
            let data;
            if (nameInput && phoneInput) {
                data = await register({
                    full_name: name,
                    phone,
                    email,
                    password
                });
            } else {
                data = await login(email, password);
            }

            setToken(data.api_token);
            localStorage.setItem('heivandre_user', JSON.stringify({
                user_id: data.user_id,
                name: data.full_name || name || email.split('@')[0],
                email,
                phone: data.phone || phone,
                role_id: data.role_id
            }));

            modal.close();
            const after = localStorage.getItem('heivandre_after_login');
            localStorage.removeItem('heivandre_after_login');

            let target;
            if (after && ['checkout.php', 'cart.php', 'account.php', 'admin.php'].includes(after.split('?')[0])) {
                target = after;
            } else if (Number(data.role_id) === 1) {
                target = 'admin.php';
            } else {
                target = 'account.php';
            }
            window.location.href = target;
        } catch (err) {
            alert(err.errors ? Object.values(err.errors).join('\n') : err.message);
            if (submitBtn) { submitBtn.textContent = form.querySelector('input[name="name"]') ? 'зарегистрироваться' : 'войти'; submitBtn.disabled = false; }
        }
    });

    modal.addEventListener('click', (e) => {
        if (e.target.closest('.close-modal') || e.target === modal) modal.close();
    });
});
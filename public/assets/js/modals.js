import { addToCart } from './cart.js';
import { fetchProducts } from './api.js'; 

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
                const productId = parseInt(urlParams.get('id'));
                const preselectedVariantId = parseInt(urlParams.get('variant_id'));
                
                const products = await fetchProducts();
                const product = products.find(p => p.id === productId);
                if (!product) throw new Error('Товар не найден');

                const imgSrc = product.image || `https://placehold.co/600x400/cccccc/333333?text=${encodeURIComponent(product.title)}`;

                modalContent.innerHTML = `
                    <div class="product-detail">
                        <img src="${imgSrc}" alt="${product.title}" style="width: 100%; height: 250px; object-fit: cover; border-radius: 8px;">
                        <div>
                            <h1>${product.title}</h1>
                            <div class="price-tag">от ${product.min_price} ₽</div>
                            <div class="stock-badge" style="color: ${product.available_stock > 0 ? 'green' : 'red'}">
                                ${product.available_stock > 0 ? `В наличии: ${product.available_stock} шт.` : 'Нет в наличии'}
                            </div>
                            <p>${product.description}</p>
                            
                            <h3>Выберите вариант</h3>
                            <select id="modal-variant-select" class="select-field" style="width: 100%; margin-bottom: 15px;">
                                ${product.variants.map(v => `
                                    <option value="${v.variant_id}" ${v.variant_id === preselectedVariantId ? 'selected' : ''} ${v.available === 0 ? 'disabled' : ''}>
                                        ${v.title} (${v.price} ₽) ${v.available === 0 ? '- Нет в наличии' : ''}
                                    </option>
                                `).join('')}
                            </select>

                            <button class="btn-primary" id="modal-add-btn" style="width: 100%; margin-top: 10px;" ${product.available_stock === 0 ? 'disabled' : ''}>
                                ${product.available_stock === 0 ? 'Нет в наличии' : 'Добавить в корзину'}
                            </button>
                        </div>
                    </div>
                `;

                const addBtn = document.getElementById('modal-add-btn');
                const selectEl = document.getElementById('modal-variant-select');
                
                if (addBtn && product.available_stock > 0) {
                    addBtn.addEventListener('click', () => {
                        const selectedId = parseInt(selectEl.value);
                        const variant = product.variants.find(v => v.variant_id === selectedId);
                        const result = addToCart(product, variant);
                        if (result.success) {
                            addBtn.textContent = 'Добавлено ✓';
                            setTimeout(() => addBtn.textContent = 'Добавить в корзину', 1500);
                        } else {
                            alert(result.message);
                        }
                    });
                }
                return; 
            }
         
            if (url.includes('confirm.php')) {
                const order = JSON.parse(localStorage.getItem('heivandre_last_order'));
                if (!order) throw new Error('Заказ не найден');

                modalContent.innerHTML = `
                    <div style="text-align: center; padding: 10px;">
                        <h1 style="color: #8C583A; margin-bottom: 10px;">Заказ оформлен!</h1>
                        <p>Номер заявки: <strong>№${order.order_id}</strong></p>
                        <p>Клиент: <strong>${order.customer_name}</strong></p>
                        <p>Способ получения: <strong>${order.delivery_method === 'pickup' ? 'Самовывоз' : 'Доставка'}</strong></p>
                        ${order.delivery_method === 'delivery' ? `<p>Адрес: <strong>${order.address}</strong></p>` : ''}
                        
                        <h3 style="text-align: left; margin-top: 20px;">Состав заказа</h3>
                        <div style="background: white; padding: 15px; border-radius: 8px; text-align: left; border: 1px solid #E8D5C4; margin-bottom: 15px;">
                            ${order.items.map(i => `
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span>${i.title} (${i.variant_title}) x${i.qty}</span>
                                    <span>${i.price * i.qty} ₽</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="price-tag" style="text-align: center; font-size: 24px;">Итого: ${order.total} ₽</div>
                        
                    </div>
                `;
                return;
            }

            
            const response = await fetch(url);
            if (!response.ok) throw new Error('Страница не найдена (404)');
            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            
            doc.querySelectorAll('nav, footer, .footer, script').forEach(el => el.remove());
            modalContent.innerHTML = doc.body.innerHTML;

        } catch (e) {
            modalContent.innerHTML = `<p style="color:red; text-align:center; padding: 20px;">Ошибка: ${e.message}</p>`;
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

    
   document.body.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.querySelector('input[name="password"]')) {
            e.preventDefault(); 

            const nameInput = form.querySelector('input[name="name"]');
            const emailInput = form.querySelector('input[name="email"]');
            const phoneInput = form.querySelector('input[name="phone_number"]');
            const passwordInput = form.querySelector('input[name="password"]');

           
            if (nameInput && nameInput.value.trim().length < 2) {
                return alert('Введите корректное имя (минимум 2 символа)');
            }
            if (emailInput && !/^\S+@\S+\.\S+$/.test(emailInput.value.trim())) {
                return alert('Введите корректный Email');
            }
            if (phoneInput) {
                const digits = phoneInput.value.replace(/\D/g, '');
                if (digits.length < 10 || digits.length > 15) {
                    return alert('Введите корректный телефон (от 10 до 15 цифр)');
                }
            }
            if (passwordInput.value.length < 6) {
                return alert('Пароль должен содержать минимум 6 символов');
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) { submitBtn.textContent = 'Отправка...'; submitBtn.disabled = true; }

            setTimeout(() => {
                const fakeUser = {
                    name: nameInput ? nameInput.value.trim() : (emailInput ? emailInput.value.trim().split('@')[0] : 'Пользователь'),
                    email: emailInput ? emailInput.value.trim() : 'Не указан',
                    phone: phoneInput ? phoneInput.value.trim() : '',
                    password: passwordInput ? passwordInput.value : ''
                };
                localStorage.setItem('heivandre_user', JSON.stringify(fakeUser));
                window.location.href = 'account.php'; 
            }, 500);
        }
    });


    modal.addEventListener('click', (e) => {
        if (e.target.closest('.close-modal') || e.target === modal) {
            modal.close();
        }
    });
});
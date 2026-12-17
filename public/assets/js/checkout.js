import { getCart, getCartTotals, clearCart } from './cart.js';
import { createOrder, getToken } from './api.js';
import { validateName, validatePhone, validateEmail, escapeHtml } from './validation.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const cart = getCart();
    const totals = getCartTotals();

    if (cart.length === 0) {
        window.location.href = 'cart.php';
        return;
    }


    if (!getToken()) {
        const container = form.closest('main') || document.body;
        container.innerHTML = `
            <div class="card-box" style="text-align:center; padding: 40px; max-width: 600px; margin: 0 auto; background: white;">
                <h2>Требуется вход</h2>
                <p style="margin: 15px 0 25px;">Чтобы оформить заказ, войдите в аккаунт.</p>
                <button class="btn-primary" id="go-login-btn" style="width: 100%;">Войти</button>
                <br><br>
                <a href="cart.php" class="btn-secondary">Вернуться в корзину</a>
            </div>
        `;
        document.getElementById('go-login-btn').addEventListener('click', () => {
            localStorage.setItem('heivandre_after_login', 'checkout.php');
            window.openModal('login.php');
        });
        return;
    }
        const storedUser = JSON.parse(localStorage.getItem('heivandre_user') || '{}');
    if (Number(storedUser.role_id) === 1) {
        const container = form.closest('main') || document.body;
        container.innerHTML = `
            <div class="card-box" style="text-align:center; padding: 40px; max-width: 600px; margin: 0 auto; background: white;">
                <h2>Оформление недоступно</h2>
                <p style="margin: 15px 0 25px;">Администратор не может оформлять заказы. Войдите под аккаунтом покупателя.</p>
                <a href="cart.php" class="btn-secondary">Вернуться в корзину</a>
            </div>
        `;
        return;
    }

  
    const summaryBox = document.getElementById('order-summary');
    const itemsHtml = cart.map(item => `
        <div style="display:flex; justify-content: space-between; margin-bottom: 5px; font-size: 14px;">
            <span>${escapeHtml(item.title)} (${escapeHtml(item.variant_title)}) x${item.qty}</span>
            <span>${item.price * item.qty} ₽</span>
        </div>
    `).join('');
    summaryBox.innerHTML = `
        ${itemsHtml}
        <hr style="margin: 10px 0; border: none; border-top: 1px solid #ddd;">
        <div class="price-tag">Итого: ${totals.totalPrice} ₽</div>
    `;

   
    const radioPickup = form.querySelector('input[value="pickup"]');
    const radioDelivery = form.querySelector('input[value="delivery"]');
    const addressInput = document.getElementById('address-input');

    function toggleAddress() {
        if (radioDelivery.checked) {
            addressInput.style.display = 'block';
            addressInput.required = true;
        } else {
            addressInput.style.display = 'none';
            addressInput.required = false;
            addressInput.value = '';
        }
    }
    radioPickup.addEventListener('change', toggleAddress);
    radioDelivery.addEventListener('change', toggleAddress);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const name = form.querySelector('input[name="name"]').value.trim();
        const phone = form.querySelector('input[name="phone"]').value.trim();
        const email = form.querySelector('input[name="email"]').value.trim();
        const deliveryMethod = form.querySelector('input[name="delivery_method"]:checked')?.value;
        const address = addressInput.value.trim();

        const error = validateName(name) || validatePhone(phone) || validateEmail(email);
        if (error) { alert(error); return; }
        if (!deliveryMethod) { alert('Выберите способ получения'); return; }
        if (deliveryMethod === 'delivery' && !address) { alert('Введите адрес доставки'); return; }

        const btn = document.getElementById('submit-btn');
        btn.textContent = 'Отправка...';
        btn.disabled = true;
        btn.style.opacity = '0.7';

        try {
            const payload = {
                customer_name: name,
                customer_phone: phone,
                customer_email: email,
                delivery_method: deliveryMethod,
                delivery_address: deliveryMethod === 'delivery' ? address : '',
                items: cart.map(i => ({ variant_id: i.variant_id, quantity: i.qty }))
            };

            const order = await createOrder(payload);

            localStorage.setItem('heivandre_last_order', JSON.stringify({
                order_id: order.order_id,
                customer_name: name,
                delivery_method: deliveryMethod,
                address,
                total: order.total_amount,
                items: cart
            }));

            clearCart();

            if (typeof window.openModal === 'function') {
                window.openModal('confirm.php');
                const modal = document.getElementById('universal-modal');
                modal.addEventListener('close', () => {
                    window.location.href = 'account.php';
                }, { once: true });
            } else {
                window.location.href = 'confirm.php';
            }

        } catch (err) {
            if (err.status === 401) {
                localStorage.setItem('heivandre_after_login', 'checkout.php');
                window.openModal('login.php');
            } else if (err.status === 409) {
                alert('Недостаточно товара на складе. Измените количество в корзине.');
            } else if (err.errors) {
                alert(Object.values(err.errors).join('\n'));
            } else {
                alert(err.message);
            }

            btn.textContent = 'Подтвердить заказ';
            btn.disabled = false;
            btn.style.opacity = '1';
        }
    });
});
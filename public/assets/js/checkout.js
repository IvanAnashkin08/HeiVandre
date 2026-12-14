import { getCart, getCartTotals, clearCart } from './cart.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    if (!form) return; 

    const cart = getCart();
    const totals = getCartTotals();
    

    if (cart.length === 0) {
        window.location.href = 'cart.php';
        return;
    }

    const summaryBox = document.getElementById('order-summary');
    const itemsHtml = cart.map(item => `
        <div style="display:flex; justify-content: space-between; margin-bottom: 5px; font-size: 14px;">
            <span>${item.title} (${item.variant_title}) x${item.qty}</span>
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


    form.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const name = form.querySelector('input[name="name"]').value.trim();
        const phone = form.querySelector('input[name="phone"]').value.trim();
        const email = form.querySelector('input[name="email"]').value.trim();
        const deliveryMethod = form.querySelector('input[name="delivery_method"]:checked').value;
        const address = addressInput.value.trim();

        if (!name || name.length < 2) return alert('Введите корректное ФИО');
        const phoneDigits = phone.replace(/\D/g, '');
        if (phoneDigits.length < 10 || phoneDigits.length > 15) {
            return alert('Некорректный номер телефона. Должно быть от 10 до 15 цифр.');
        }
        if (!/^\S+@\S+\.\S+$/.test(email)) return alert('Некорректный Email');
        if (deliveryMethod === 'delivery' && !address) return alert('Введите адрес доставки');

        const btn = document.getElementById('submit-btn');
        btn.textContent = 'Отправка...';
        btn.disabled = true;
        btn.style.opacity = '0.7';

       
          setTimeout(() => {
            const orderData = {
                order_id: Math.floor(Math.random() * 9000) + 1000,
                date: new Date().toLocaleDateString('ru-RU'),
                customer_name: name,
                phone: phone,
                email: email,
                delivery_method: deliveryMethod,
                address: address,
                total: totals.totalPrice,
                items: cart
            };
            
            localStorage.setItem('heivandre_last_order', JSON.stringify(orderData));
            
            let existingOrders = JSON.parse(localStorage.getItem('heivandre_orders')) || [];
            existingOrders.push({
                id: orderData.order_id,
                date: orderData.date,
                composition: cart.map(item => `${item.title} (${item.qty} шт.)`).join(', '),
                total: orderData.total,
                status: 'Новый'
            });
            localStorage.setItem('heivandre_orders', JSON.stringify(existingOrders));
            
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
        }, 1500);
    });
});

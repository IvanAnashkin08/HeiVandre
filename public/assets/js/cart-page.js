import { getCart, changeQty, removeFromCart, getCartTotals } from './cart.js';

document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('cart-tbody');
    if (!tbody) return; 

    function renderCart() {
        const cart = getCart();
        tbody.innerHTML = '';

        if (cart.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align:center; padding: 40px 20px;">
                        <pre style="font-family: 'MS Gothic', 'Osaka-Mono', 'Courier New', monospace; font-size: 15px; line-height: 1.1; color: #555; white-space: pre; letter-spacing: 0; text-align: left; display: inline-block; margin: 0 auto 15px auto;">
            ________
　　　　　 /  ＞　　フ 
　　　　　| 　_　 _ l    
　 　　　／\` ミ＿xノ  
　　 　 /　　　 　 |
　　　 /　 ヽ　　 ﾉ
　 　 │　　|　|　|
　／￣|　　 |　|　|
　| (￣ヽ＿_ヽ_)__)
　＼二つ
                        </pre>
                        <br>
                        <span style="font-size: 18px; font-weight: bold; color: #333;">Ваша корзина пуста</span>
                    </td>
                </tr>
            `;
            updateTotals(0, 0);
            return;
        }

        cart.forEach(item => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${item.title} <br><small style="color:gray">${item.variant_title}</small></td>
                <td>${item.price} ₽</td>
                <td>
                    <div class="qty-controls">
                        <button class="btn-secondary dec-btn" data-variant="${item.variant_id}">-</button>
                        <span>${item.qty}</span>
                        <button class="btn-secondary inc-btn" data-variant="${item.variant_id}">+</button>
                    </div>
                </td>
                <td>${item.price * item.qty} ₽</td>
                <td><button class="btn-secondary del-btn" data-variant="${item.variant_id}">✕</button></td>
            `;
            tbody.appendChild(tr);
        });

        const totals = getCartTotals();
        updateTotals(totals.totalPrice, totals.totalQty);
        attachEvents();
    }

    function updateTotals(total, qty) {
        const countEl = document.getElementById('cart-count');
        const totalEl = document.getElementById('cart-total');
        if (countEl) countEl.textContent = `Позиций: ${qty}`;
        if (totalEl) totalEl.textContent = `${total} ₽`;
        
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            if (qty === 0) {
                checkoutBtn.style.pointerEvents = 'none';
                checkoutBtn.style.opacity = '0.5';
            } else {
                checkoutBtn.style.pointerEvents = 'auto';
                checkoutBtn.style.opacity = '1';
            }
        }
    }

    function attachEvents() {
        document.querySelectorAll('.inc-btn').forEach(b => b.addEventListener('click', (e) => {
            changeQty(parseInt(e.target.dataset.variant), 1);
            renderCart();
        }));
        document.querySelectorAll('.dec-btn').forEach(b => b.addEventListener('click', (e) => {
            changeQty(parseInt(e.target.dataset.variant), -1);
            renderCart();
        }));
        document.querySelectorAll('.del-btn').forEach(b => b.addEventListener('click', (e) => {
            removeFromCart(parseInt(e.target.dataset.variant));
            renderCart();
        }));
    }

    renderCart(); 
});
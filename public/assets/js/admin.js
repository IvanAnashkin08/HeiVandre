import {
    getMe, getToken, setToken, logout,
    fetchProducts, fetchCategories, fetchOrders,
    adminFetchUsers, adminFetchLogs,
    adminCreateProduct, adminUpdateProduct, adminArchiveProduct,
    adminUpdateStock, adminUpdateOrderStatus,
    adminCreateCategory, adminDeleteCategory
} from './api.js';
import { escapeHtml } from './validation.js';

const STATUS_LABELS = {
    new: 'Новый',
    processing: 'В обработке',
    shipped: 'Отправлен',
    completed: 'Выполнен',
    cancelled: 'Отменён'
};

document.addEventListener('DOMContentLoaded', async () => {
    if (!getToken()) {
        window.location.href = 'index.php';
        return;
    }

    let me;
    try {
        me = await getMe();
    } catch (_) {
        setToken(null);
        localStorage.removeItem('heivandre_user');
        window.location.href = 'index.php';
        return;
    }

    if (Number(me.role_id) !== 1) {
        renderNotFound();
        return;
    }

    document.getElementById('admin-logout').addEventListener('click', async (e) => {
        e.preventDefault();
        await logout();
        setToken(null);
        localStorage.removeItem('heivandre_user');
        window.location.href = 'index.php';
    });

    renderLayout();
    await Promise.all([loadCategories(), loadProducts(), loadOrders(), loadUsers(), loadLogs()]);
});

function renderNotFound() {
    document.title = '404 | HeiVandre';
    document.body.innerHTML = `
        <main class="page-container">
            <div class="card-box" style="max-width: 600px; margin: 60px auto; text-align: center; background: white; padding: 40px;">
                <h1 style="margin-bottom: 10px;">404</h1>
                <h2 style="margin-bottom: 20px;">Страница не найдена</h2>
                <p style="margin-bottom: 25px; color: #666;">Такой страницы не существует или у вас недостаточно прав.</p>
                <a href="index.php" class="btn-primary">На главную</a>
            </div>
        </main>
    `;
}

function renderLayout() {
    document.getElementById('admin-main').innerHTML = `
        <div class="category-bar">
            <a href="#products" class="btn-primary">Товары и остатки</a>
            <a href="#categories" class="btn-secondary">Категории</a>
            <a href="#orders" class="btn-secondary">Заказы</a>
            <a href="#users" class="btn-secondary">Пользователи</a>
            <a href="#logs" class="btn-secondary">Журнал действий</a>
        </div>

        <section id="products" class="card-box">
            <h2>Товары и остатки</h2>
            <form class="toolbar" id="product-create-form" style="margin: 15px 0;">
                <select class="select-field" name="category_id" id="pc-category" required></select>
                <input class="input-field" name="title" placeholder="Название товара" required>
                <input class="input-field" name="sku" placeholder="SKU" required>
                <input class="input-field" name="variant_title" placeholder="Вариант" value="Стандарт" required>
                <input class="input-field" name="price" type="number" min="0" step="0.01" placeholder="Цена" required>
                <input class="input-field" name="quantity" type="number" min="0" step="1" placeholder="Остаток" required>
                <button class="btn-primary" type="submit">Добавить товар</button>
            </form>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Категория</th>
                            <th>Мин. цена</th>
                            <th>Остаток</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody id="products-tbody"></tbody>
                </table>
            </div>
        </section>

        <section id="categories" class="card-box">
            <h2>Категории</h2>
            <form class="toolbar" id="category-create-form" style="margin: 15px 0;">
                <input class="input-field" name="name" placeholder="Название категории" required>
                <input class="input-field" name="slug" placeholder="slug (латиницей)" required>
                <button class="btn-primary" type="submit">Добавить</button>
            </form>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Название</th><th>Slug</th><th>Действия</th></tr>
                    </thead>
                    <tbody id="categories-tbody"></tbody>
                </table>
            </div>
        </section>

        <section id="orders" class="card-box">
            <h2>Заказы</h2>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Клиент</th>
                            <th>Телефон</th>
                            <th>Сумма</th>
                            <th>Получение</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody id="orders-tbody"></tbody>
                </table>
            </div>
        </section>

        <section id="users" class="card-box">
            <h2>Пользователи</h2>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>ФИО</th><th>Email</th><th>Телефон</th><th>Роль</th></tr>
                    </thead>
                    <tbody id="users-tbody"></tbody>
                </table>
            </div>
        </section>

        <section id="logs" class="card-box">
            <h2>Журнал действий</h2>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Дата</th><th>Пользователь</th><th>Заказ</th><th>Статус</th><th>Комментарий</th></tr>
                    </thead>
                    <tbody id="logs-tbody"></tbody>
                </table>
            </div>
        </section>
    `;

    document.getElementById('product-create-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            await adminCreateProduct({
                category_id: parseInt(fd.get('category_id'), 10),
                title: fd.get('title'),
                sku: fd.get('sku'),
                variant_title: fd.get('variant_title'),
                price: parseFloat(fd.get('price')),
                quantity: parseInt(fd.get('quantity'), 10),
                description: ''
            });
            e.target.reset();
            await Promise.all([loadProducts(), loadCategories()]);
        } catch (err) {
            alert(err.errors ? Object.values(err.errors).join('\n') : err.message);
        }
    });

    document.getElementById('category-create-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            await adminCreateCategory(fd.get('name'), fd.get('slug'));
            e.target.reset();
            await loadCategories();
        } catch (err) {
            alert(err.errors ? Object.values(err.errors).join('\n') : err.message);
        }
    });
}

async function loadCategories() {
    try {
        const categories = await fetchCategories();
        const tbody = document.getElementById('categories-tbody');
        const select = document.getElementById('pc-category');
        if (!tbody || !select) return;

        select.innerHTML = categories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
        tbody.innerHTML = categories.map(c => `
            <tr>
                <td>${c.id}</td>
                <td>${escapeHtml(c.name)}</td>
                <td>${escapeHtml(c.slug)}</td>
                <td><button class="btn-secondary del-cat-btn" data-id="${c.id}">Удалить</button></td>
            </tr>
        `).join('') || `<tr><td colspan="4" style="text-align:center; color:gray;">Нет категорий</td></tr>`;

        tbody.querySelectorAll('.del-cat-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                if (!confirm('Удалить категорию?')) return;
                try {
                    await adminDeleteCategory(parseInt(e.target.dataset.id, 10));
                    await loadCategories();
                } catch (err) {
                    alert(err.message);
                }
            });
        });
    } catch (err) { console.error(err); }
}

async function loadProducts() {
    try {
        const products = await fetchProducts({ include_archived: 1 });
        const tbody = document.getElementById('products-tbody');
        if (!tbody) return;

        if (!products || products.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:gray;">Нет товаров</td></tr>`;
            return;
        }

        tbody.innerHTML = products.map(p => {
            const variants = p.variants || [];
            const isArchived = Number(p.is_archived) === 1;

            const variantsRow = variants.map(v => `
                <div style="display:flex; align-items:center; gap:8px; margin-top:6px;">
                    <span style="min-width: 180px;">${escapeHtml(v.title)} (ID ${v.variant_id})</span>
                    <input type="number" min="0" class="input-field stock-input" data-variant="${v.variant_id}" value="${v.quantity}" style="width: 100px;">
                    <button class="btn-secondary stock-save-btn" data-variant="${v.variant_id}" style="padding: 4px 8px; font-size: 12px;">Сохранить остаток</button>
                </div>
            `).join('');

            return `
            <tr>
                <td>${p.id}</td>
                <td>${escapeHtml(p.title)}</td>
                <td>${escapeHtml(p.category_name || '')}</td>
                <td>${p.min_price} ₽</td>
                <td>${p.available_stock}</td>
                <td>${isArchived ? '<span style="color:red">В архиве</span>' : '<span style="color:green">Активен</span>'}</td>
                <td>
                   ${isArchived
    ? `<button class="btn-secondary unarchive-btn" data-id="${p.id}">Вернуть из архива</button>`
    : `<button class="btn-secondary archive-btn" data-id="${p.id}">В архив</button>`}
                    <details style="margin-top:8px;">
                        <summary style="cursor:pointer;">Варианты и остатки</summary>
                        ${variantsRow}
                    </details>
                </td>
            </tr>`;
        }).join('');

        tbody.querySelectorAll('.archive-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                if (!confirm('Переместить товар в архив?')) return;
                try {
                    await adminArchiveProduct(parseInt(e.target.dataset.id, 10));
                    await loadProducts();
                } catch (err) {
                    alert(err.message);
                }
            });
        });
        tbody.querySelectorAll('.unarchive-btn').forEach(btn => {
    btn.addEventListener('click', async (e) => {
        if (!confirm('Вернуть товар из архива?')) return;
        try {
            await adminUpdateProduct(parseInt(e.target.dataset.id, 10), { is_archived: 0 });
            await loadProducts();
        } catch (err) {
            alert(err.message);
        }
    });
});

        

        tbody.querySelectorAll('.stock-save-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const variantId = parseInt(e.target.dataset.variant, 10);
                const input = tbody.querySelector(`.stock-input[data-variant="${variantId}"]`);
                const qty = parseInt(input.value, 10);
                if (isNaN(qty) || qty < 0) { alert('Некорректный остаток'); return; }
                try {
                    await adminUpdateStock({ variant_id: variantId, quantity: qty });
                    await loadProducts();
                } catch (err) {
                    alert(err.message);
                }
            });
        });
    } catch (err) { console.error(err); }
}

async function loadOrders() {
    try {
        const orders = await fetchOrders();
        const tbody = document.getElementById('orders-tbody');
        if (!tbody) return;

        if (!orders || orders.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:gray;">Заказов пока нет</td></tr>`;
            return;
        }

        tbody.innerHTML = orders.map(o => {
            const statusOptions = ['new', 'processing', 'shipped', 'completed', 'cancelled']
                .map(s => `<option value="${s}" ${o.status === s ? 'selected' : ''}>${STATUS_LABELS[s]}</option>`)
                .join('');

            return `
            <tr>
                <td>№${o.id}</td>
                <td>${escapeHtml(o.customer_name)}</td>
                <td>${escapeHtml(o.customer_phone)}</td>
                <td>${o.total_amount} ₽</td>
                <td>${o.delivery_method === 'pickup' ? 'Самовывоз' : 'Доставка'}</td>
                <td>
                    <select class="select-field order-status-select" data-id="${o.id}">
                        ${statusOptions}
                    </select>
                </td>
            </tr>`;
        }).join('');

        tbody.querySelectorAll('.order-status-select').forEach(sel => {
            sel.addEventListener('change', async (e) => {
                const id = parseInt(e.target.dataset.id, 10);
                try {
                    await adminUpdateOrderStatus(id, e.target.value);
                    await Promise.all([loadOrders(), loadLogs()]);
                } catch (err) {
                    alert(err.message);
                    await loadOrders();
                }
            });
        });
    } catch (err) { console.error(err); }
}

async function loadUsers() {
    try {
        const users = await adminFetchUsers();
        const tbody = document.getElementById('users-tbody');
        if (!tbody) return;

        tbody.innerHTML = users.map(u => `
            <tr>
                <td>${u.id}</td>
                <td>${escapeHtml(u.full_name)}</td>
                <td>${escapeHtml(u.email)}</td>
                <td>${escapeHtml(u.phone || '')}</td>
                <td>${Number(u.role_id) === 1 ? 'Администратор' : 'Покупатель'}</td>
            </tr>
        `).join('');
    } catch (err) { console.error(err); }
}

async function loadLogs() {
    try {
        const logs = await adminFetchLogs();
        const tbody = document.getElementById('logs-tbody');
        if (!tbody) return;

        if (!logs || logs.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; color:gray;">Журнал пуст</td></tr>`;
            return;
        }

        tbody.innerHTML = logs.map(l => `
            <tr>
                <td>${escapeHtml(l.created_at || '')}</td>
                <td>${escapeHtml(l.changed_by_name || '—')}</td>
                <td>№${l.order_id}</td>
                <td>${escapeHtml(l.status)}</td>
                <td>${escapeHtml(l.comment || '')}</td>
            </tr>
        `).join('');
    } catch (err) { console.error(err); }
}
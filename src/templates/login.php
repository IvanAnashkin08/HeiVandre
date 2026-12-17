<!DOCTYPE html>
<html lang="ru">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="UTF-8">
<title>HeiVandre | Вход</title>
<link href="/assets/css/base.css" rel="stylesheet">
<link href="/assets/css/layout.css" rel="stylesheet">
</head>
<body>
<div class="register_text"><h1>Вход</h1></div>
<div class="register_form">
<form id="login-form">
    <input name="email" type="email" placeholder="email" required><br><br>
    <input name="password" type="password" placeholder="пароль" required><br><br>
    <button type="submit">войти</button><br><br>
</form>
<p style="text-align: center; margin-bottom: 20px;">
    Нет аккаунта? <a href="register.php" style="color: #8C583A; font-weight: bold;">Зарегистрироваться</a>
</p>
<a class="btn-secondary" href="index.php">назад на сайт</a>
</div>

<script type="module">
import { login, setToken } from '/assets/js/api.js';
import { validateEmail, validatePassword } from '/assets/js/validation.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('login-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const email = form.querySelector('input[name="email"]').value.trim();
        const password = form.querySelector('input[name="password"]').value;

        const error = validateEmail(email) || validatePassword(password);
        if (error) { alert(error); return; }

        const btn = form.querySelector('button[type="submit"]');
        btn.textContent = 'Отправка...';
        btn.disabled = true;

        try {
            const data = await login(email, password);
            setToken(data.api_token);
            localStorage.setItem('heivandre_user', JSON.stringify({
                user_id: data.user_id,
                name: data.full_name || email.split('@')[0],
                email,
                phone: data.phone || '',
                role_id: data.role_id
            }));

            const after = localStorage.getItem('heivandre_after_login');
            localStorage.removeItem('heivandre_after_login');
            let target;
            if (after && ['checkout.php', 'cart.php', 'account.php', 'admin.php'].includes(after.split('?')[0])) {
                target = after;
            } else if (Number(data.role_id) === 1) {
                target = 'admin.php';
            } else {
                target = 'account.php';
            }window.location.href = target;
            
        } catch (err) {
            alert(err.message);
            btn.textContent = 'войти';
            btn.disabled = false;
        }
    });
});
</script>
</body>
</html>
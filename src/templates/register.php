<!DOCTYPE html>
<html lang="ru">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="UTF-8">
<title>HeiVandre | Регистрация</title>
<link href="/assets/css/base.css" rel="stylesheet">
<link href="/assets/css/layout.css" rel="stylesheet">
</head>
<body>
<div class="register_text"><h1>Регистрация</h1></div>
<div class="register_form">
<form id="register-form">
    <input name="name" placeholder="фио" required><br><br>
    <input name="phone_number" placeholder="телефон" required><br><br>
    <input name="email" type="email" placeholder="email" required><br><br>
    <input name="password" type="password" placeholder="пароль" required><br><br>
    <button type="submit">зарегистрироваться</button><br><br>
</form>
<p style="text-align: center; margin-bottom: 20px;">
    Уже есть аккаунт? <a href="login.php" style="color: #8C583A; font-weight: bold;">Войти</a>
</p>
<a class="btn-secondary" href="index.php">назад на сайт</a>
</div>

<script type="module">
import { register, setToken } from '/assets/js/api.js';
import { validateName, validatePhone, validateEmail, validatePassword } from '/assets/js/validation.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('register-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const name = form.querySelector('input[name="name"]').value.trim();
        const phone = form.querySelector('input[name="phone_number"]').value.trim();
        const email = form.querySelector('input[name="email"]').value.trim();
        const password = form.querySelector('input[name="password"]').value;

        const error = validateName(name) || validatePhone(phone) || validateEmail(email) || validatePassword(password);
        if (error) { alert(error); return; }

        const btn = form.querySelector('button[type="submit"]');
        btn.textContent = 'Отправка...';
        btn.disabled = true;

        try {
            const data = await register({ full_name: name, phone, email, password });
            setToken(data.api_token);
            localStorage.setItem('heivandre_user', JSON.stringify({
                user_id: data.user_id,
                name,
                email,
                phone,
                role_id: 2
            }));
            window.location.href = 'account.php';
        } catch (err) {
            alert(err.errors ? Object.values(err.errors).join('\n') : err.message);
            btn.textContent = 'зарегистрироваться';
            btn.disabled = false;
        }
    });
});
</script>
</body>
</html>
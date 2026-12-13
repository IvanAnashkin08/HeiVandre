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

<div class="register_text">
<h1>Вход</h1>
</div>

<div class="register_form">
<form id="login-form">
    <input name="email" type="email" placeholder="email" required><br><br>
    <input name="password" type="password" placeholder="пароль" required><br><br>
    <button type="submit">войти</button> <br><br>
</form>

<p style="text-align: center; margin-bottom: 20px;">
    Нет аккаунта? <a href="register.php" style="color: #8C583A; font-weight: bold;">Зарегистрироваться</a>
</p>

</div>


<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('login-form');
    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault(); 
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.textContent = 'Отправка...'; btn.disabled = true; }

            setTimeout(() => {
                const email = form.querySelector('input[name="email"]').value;
                const password = form.querySelector('input[name="password"]').value;
                
                
                localStorage.setItem('heivandre_user', JSON.stringify({ 
                    name: email.split('@')[0], 
                    email: email, 
                    password: password, 
                    phone: '' 
                }));
                
                
                window.location.href = 'account.php';
            }, 500);
        });
    }
});
</script>
</body>
</html>
<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Магазин</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .auth-container { max-width: 400px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; border: 1px solid #e5e5e5; }
        .auth-form { display: flex; flex-direction: column; gap: 15px; margin-top: 20px; }
        .auth-form input { padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 16px; }
        .auth-form button { padding: 12px; font-size: 16px; font-weight: 600; color: #fff; background: #0b62c4; border: none; border-radius: 4px; cursor: pointer; }
        .auth-form button:hover { background: #094f9e; }
        .error-msg { color: #d32f2f; font-size: 14px; display: none; margin-top: 10px; }
    </style>
</head>
<body>
	<!-- ВСТАВЛЯЕМ ШАПКУ -->
	<?php include __DIR__ . '/_header.php'; ?>
	<div class="container">
		<div class="auth-container">
			<h1>Вход в систему</h1>
			<p>Введите ваши данные для доступа к профилю.</p>
			
			<form id="login-form" class="auth-form">
				<input type="text" id="username" name="username" placeholder="Имя пользователя" required>
				<input type="password" id="password" name="password" placeholder="Пароль" required>
				<button type="submit">Войти</button>
				<div id="error" class="error-msg"></div>
			</form>
			
			<a href="register.php" class="auth-link" style="display: block; text-align: center; margin-top: 15px; font-size: 14px;">
				Нет аккаунта? Зарегистрироваться
			</a>
			<?php if (isset($_GET['registered'])): ?>
		<div style="color: #2e7d32; background: #e8f5e9; padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 14px;">
			Регистрация прошла успешно! Теперь вы можете войти.
		</div>
	<?php endif; ?>

		</div>
	</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Если токен уже есть, отправляем в профиль
    if (localStorage.getItem('auth_token')) {
        window.location.href = 'profile.php';
        return;
    }

    const form = document.getElementById('login-form');
    const errorDiv = document.getElementById('error');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorDiv.style.display = 'none';

        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;

        try {
            const res = await fetch('api/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, password })
            });

            const data = await res.json();

            if (!res.ok) {
                throw new Error(data.error || 'Ошибка входа');
            }

            // Сохраняем токен в localStorage
            localStorage.setItem('auth_token', data.token);
            localStorage.setItem('auth_username', data.user.username);
            localStorage.setItem('auth_privilege', data.user.privilege);
			localStorage.setItem('auth_user_id', data.user.id); // <-- ДОБАВИТЬ ЭТО

            // Перекидываем в профиль
            window.location.href = 'profile.php';

        } catch (err) {
            errorDiv.textContent = err.message;
            errorDiv.style.display = 'block';
        }
    });
});
</script>
</body>
</html>
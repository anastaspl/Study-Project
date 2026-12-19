<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Магазин</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .auth-container { max-width: 400px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; border: 1px solid #e5e5e5; }
        .auth-form { display: flex; flex-direction: column; gap: 15px; margin-top: 20px; }
        
        /* Обертка для поля, чтобы текст ошибки был под ним */
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        
        .auth-form input { padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 16px; }
        .auth-form button { padding: 12px; font-size: 16px; font-weight: 600; color: #fff; background: #0b62c4; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; }
        .auth-form button:hover { background: #094f9e; }
        
        /* Стиль для красной ошибки под полем */
        .field-error { color: #d32f2f; font-size: 13px; display: none; margin-top: 2px; }
        .error-msg { color: #d32f2f; font-size: 14px; display: none; margin-top: 10px; text-align: center; }
        
        .auth-link { display: block; text-align: center; margin-top: 15px; font-size: 14px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container">
        <div class="auth-container">
            <h1>Регистрация</h1>
            <p>Создайте новый аккаунт.</p>
            
            <form id="register-form" class="auth-form">
                <!-- Имя пользователя -->
                <div class="form-group">
                    <input type="text" id="username" name="username" placeholder="Имя пользователя" required>
                    <div id="error-username" class="field-error"></div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <input type="text" id="email" name="email" placeholder="Email" required>
                    <div id="error-email" class="field-error"></div>
                </div>

                <!-- Пароль -->
                <div class="form-group">
                    <input type="password" id="password" name="password" placeholder="Пароль" required>
                    <div id="error-password" class="field-error"></div>
                </div>

                <!-- Подтверждение пароля -->
                <div class="form-group">
                    <input type="password" id="password_confirm" name="password_confirm" placeholder="Повторите пароль" required>
                    <div id="error-password_confirm" class="field-error"></div>
                </div>
                
                <button type="submit">Зарегистрироваться</button>
                <div id="error-server" class="error-msg"></div>
            </form>
            
            <a href="login.php" class="auth-link">Уже есть аккаунт? Войти</a>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('register-form');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirm');
    const serverError = document.getElementById('error-server');

    // Функция для вывода ошибки под конкретным полем
    function setError(inputId, message) {
        const errorDiv = document.getElementById('error-' + inputId);
        if (message) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
        } else {
            errorDiv.style.display = 'none';
        }
    }

    // --- ВАЛИДАЦИЯ КАЖДОГО ПОЛЯ ПРИ ВВОДЕ ---

    function validateUsername() {
        const val = usernameInput.value.trim();
        if (val.length < 2 || val.length > 30) {
            setError('username', 'От 2 до 30 символов.');
            return false;
        }
        if (!/^[a-zA-Zа-яА-ЯёЁ\s_.-]+$/.test(val)) {
            setError('username', 'Только буквы, пробелы и символы: _ - .');
            return false;
        }
        setError('username', ''); // Очищаем ошибку, если всё ок
        return true;
    }

    function validateEmail() {
        const val = emailInput.value.trim();
        // Регулярное выражение для email (поддерживает кириллицу и требует точку в домене)
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(val)) {
            setError('email', 'Введите корректный email (с доменом, например .ru или .com)');
            return false;
        }
        setError('email', '');
        return true;
    }

    function validatePassword() {
        const val = passwordInput.value;
        if (val.length < 8) {
            setError('password', 'Минимум 8 символов.');
            return false;
        }
        if (!/[A-ZА-ЯЁ]/.test(val)) {
            setError('password', 'Нужна хотя бы одна заглавная буква.');
            return false;
        }
        if (!/\d/.test(val)) {
            setError('password', 'Нужна хотя бы одна цифра.');
            return false;
        }
        if (!/[^a-zA-Zа-яА-ЯёЁ0-9]/.test(val)) {
            setError('password', 'Нужен хотя бы один спецсимвол (!@#$%^&*).');
            return false;
        }
        setError('password', '');
        return true;
    }

    function validateConfirm() {
        if (confirmInput.value !== passwordInput.value) {
            setError('password_confirm', 'Пароли не совпадают.');
            return false;
        }
        setError('password_confirm', '');
        return true;
    }

    // Слушаем события: когда пользователь уходит с поля (blur) или что-то печатает (input)
    usernameInput.addEventListener('blur', validateUsername);
    emailInput.addEventListener('blur', validateEmail);
    passwordInput.addEventListener('blur', validatePassword);
    confirmInput.addEventListener('blur', validateConfirm);

    // При вводе пароля также проверяем совпадение второго поля
    passwordInput.addEventListener('input', () => {
        if (confirmInput.value !== '') validateConfirm();
    });

    // --- ОТПРАВКА ФОРМЫ ---
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        serverError.style.display = 'none';

        // Запускаем все проверки сразу перед отправкой
        const isUserValid = validateUsername();
        const isEmailValid = validateEmail();
        const isPassValid = validatePassword();
        const isConfirmValid = validateConfirm();

        if (!isUserValid || !isEmailValid || !isPassValid || !isConfirmValid) {
            return; // Если есть ошибки, не отправляем
        }

        const username = usernameInput.value.trim();
        const email = emailInput.value.trim();
        const password = passwordInput.value;
        const password_confirm = confirmInput.value;

        try {
            const res = await fetch('api/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, email, password, password_confirm })
            });

            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Ошибка регистрации');

            window.location.href = 'login.php?registered=1';

        } catch (err) {
            // Если сервер вернул ошибку (например, email уже занят)
            serverError.textContent = err.message;
            serverError.style.display = 'block';
        }
    });
});
</script>
</body>
</html>
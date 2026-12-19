<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль — Магазин</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .profile-container { max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; border: 1px solid #e5e5e5; text-align: center; }
        .profile-container h1 { margin-bottom: 10px; }
        .profile-container p { color: #666; margin-bottom: 30px; }
        .btn-logout { display: inline-block; padding: 10px 20px; background: #d32f2f; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn-logout:hover { background: #b71c1c; }
        
        .address-box { margin-top: 30px; text-align: left; background: #f9f9f9; padding: 20px; border-radius: 8px; }
        .address-box h3 { margin-bottom: 5px; }
        .address-box p { margin-bottom: 10px; font-size: 14px; }
        .address-box textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; font-family: inherit; resize: vertical; }
        .btn-save { display: inline-block; padding: 10px 20px; background: #2e7d32; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn-save:hover { background: #1b5e20; }
        .status-msg { margin-left: 10px; font-size: 14px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container">
        <div class="profile-container">
            <h1 id="welcome-text">Загрузка...</h1>
            <p>Вы успешно вошли в систему.</p>
            
            <!-- Блок адреса -->
            <div class="address-box">
                <h3>Адрес доставки</h3>
                <p>Укажите ваш адрес, чтобы он автоматически подставлялся при оформлении заказа.</p>
                <textarea id="address-input" rows="3" placeholder="Город, улица, дом, квартира..."></textarea>
                <button id="save-address-btn" class="btn-save">Сохранить адрес</button>
                <span id="address-status" class="status-msg"></span>
            </div>

            <button id="logout-btn" class="btn-logout" style="margin-top: 30px;">Выйти из профиля</button>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const token = localStorage.getItem('auth_token');
    const username = localStorage.getItem('auth_username');

    // Защита: если токена нет, выкидываем на страницу логина
    if (!token || !username) {
        window.location.href = 'login.php';
        return;
    }

    // Выводим приветствие
    document.getElementById('welcome-text').textContent = `Добро пожаловать, ${username}!`;

    // --- Работа с адресом ---
    const addressInput = document.getElementById('address-input');
    const saveBtn = document.getElementById('save-address-btn');
    const statusSpan = document.getElementById('address-status');

    // 1. Загружаем текущий адрес при открытии страницы
    async function loadAddress() {
        try {
            const res = await fetch('api/user_profile.php', {
                headers: { 'X-Auth-Token': token }
            });
            if (res.ok) {
                const data = await res.json();
                addressInput.value = data.address || '';
            } else {
                console.error('Не удалось загрузить профиль');
            }
        } catch (e) {
            console.error('Ошибка сети при загрузке адреса');
        }
    }
    loadAddress();

    // 2. Сохраняем новый адрес
    saveBtn.addEventListener('click', async () => {
        const address = addressInput.value.trim();
        
                // Проверка длины
        if (address.length < 10) {
            statusSpan.textContent = 'Адрес слишком короткий. Укажите город, улицу и дом.';
            statusSpan.style.color = 'red';
            return;
        }

        // Проверка на наличие цифр (номера дома)
        if (!/\d/.test(address)) {
            statusSpan.textContent = 'Укажите номер дома (цифру).';
            statusSpan.style.color = 'red';
            return;
        }

        // Проверка на наличие букв
        if (!/[а-яА-ЯёЁa-zA-Z]/.test(address)) {
            statusSpan.textContent = 'Адрес должен содержать буквы.';
            statusSpan.style.color = 'red';
            return;
        }

        // Проверка на недопустимые символы
        if (!/^[а-яА-ЯёЁa-zA-Z0-9\s\,\.\-\/\№]+$/.test(address)) {
            statusSpan.textContent = 'Адрес содержит недопустимые символы.';
            statusSpan.style.color = 'red';
            return;
        }

        statusSpan.textContent = 'Сохранение...';
        statusSpan.style.color = '#666';

        try {
            const res = await fetch('api/user_update_address.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-Auth-Token': token
                },
                body: JSON.stringify({ address: address })
            });
            
            const data = await res.json();
            
            if (res.ok) {
                statusSpan.textContent = 'Адрес сохранен!';
                statusSpan.style.color = '#2e7d32';
                setTimeout(() => statusSpan.textContent = '', 3000);
            } else {
                statusSpan.textContent = 'Ошибка: ' + (data.error || 'Сервер не ответил');
                statusSpan.style.color = 'red';
            }
        } catch (e) {
            statusSpan.textContent = 'Ошибка сети';
            statusSpan.style.color = 'red';
        }
    });

    // --- Выход ---
    document.getElementById('logout-btn').addEventListener('click', () => {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('auth_username');
        localStorage.removeItem('auth_privilege');
        window.location.href = 'index.php';
    });
});
</script>
</body>
</html>
<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина — Магазин</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container">
        <h1 class="cart-page-title">Корзина</h1>
        <div id="cart-container">
            <p>Загрузка...</p>
        </div>
        
        <div class="cart-summary" id="cart-summary" style="display:none;">
            <!-- Блок с адресом доставки -->
            <div style="text-align: left; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #e5e5e5;">
                <label for="checkout-address" style="font-weight: 600; display: block; margin-bottom: 5px;">Адрес доставки:</label>
                <textarea id="checkout-address" rows="2" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" placeholder="Введите адрес доставки (город, улица, дом, квартира)"></textarea>
                <small id="address-hint" style="color: #666; display: none;">Адрес взят из вашего профиля. Вы можете его изменить.</small>
            </div>

            <div class="cart-total">Итого: <span id="total-price">0</span> ₽</div>
            <button class="cart-clear-btn" id="clear-cart-btn">Очистить корзину</button>
            <button class="cart-checkout-btn" id="checkout-btn">Купить</button>
            <div class="cart-warning" id="cart-error" style="display:none;"></div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const container = document.getElementById('cart-container');
    const summary = document.getElementById('cart-summary');
    const totalEl = document.getElementById('total-price');
    const errorEl = document.getElementById('cart-error');
    const checkoutAddress = document.getElementById('checkout-address');
    const addressHint = document.getElementById('address-hint');
    const token = localStorage.getItem('auth_token');

    if (cart.length === 0) {
        container.innerHTML = '<p>Ваша корзина пуста. <a href="index.php">Перейти к покупкам</a></p>';
        return;
    }

    // Загружаем актуальные данные о товарах
    let totalPrice = 0;
    let html = '';

    for (const item of cart) {
        try {
            const res = await fetch(`api/product.php?id=${item.id}`);
            if (!res.ok) throw new Error('Товар не найден');
            const product = await res.json();

            totalPrice += product.price * item.quantity;
            const img = product.mainImage ? product.mainImage : 'img/no-image.jpg';

            html += `
                <div class="cart-item" data-id="${product.id}">
                    <img src="${img}" class="cart-item__image" alt="${product.name}">
                    <div class="cart-item__info">
                        <div class="cart-item__name">${product.name}</div>
                        <div class="cart-item__price">${(product.price / 100).toLocaleString('ru-RU')} ₽ / шт.</div>
                    </div>
                    <div class="cart-item__controls">
                        <button class="cart-btn dec-btn">-</button>
                        <span class="qty-display">${item.quantity}</span>
                        <button class="cart-btn inc-btn" ${item.quantity >= product.quantity ? 'disabled' : ''}>+</button>
                        <button class="cart-remove">Удалить</button>
                    </div>
                </div>
            `;
        } catch (e) {
            html += `<div class="cart-item"><p style="color:red;">Товар удален из магазина</p></div>`;
        }
    }

    container.innerHTML = html;
    summary.style.display = 'block';
    totalEl.textContent = (totalPrice / 100).toLocaleString('ru-RU');

    // Автозаполнение адреса, если пользователь авторизован
    if (token && checkoutAddress) {
        try {
            const res = await fetch('api/user_profile.php', {
                headers: { 'X-Auth-Token': token }
            });
            if (res.ok) {
                const data = await res.json();
                if (data.address) {
                    checkoutAddress.value = data.address;
                    addressHint.style.display = 'block';
                }
            }
        } catch (e) {
            console.log('Не удалось загрузить адрес профиля');
        }
    }

    // --- Логика кнопок ---
    function saveCart() {
        localStorage.setItem('cart', JSON.stringify(cart));
        if (window.updateCartCount) window.updateCartCount();
        location.reload();
    }

    document.getElementById('clear-cart-btn').addEventListener('click', () => {
        if(confirm('Очистить корзину?')) {
            localStorage.removeItem('cart');
            if (window.updateCartCount) window.updateCartCount();
            location.reload();
        }
    });

    container.addEventListener('click', (e) => {
        const cartItem = e.target.closest('.cart-item');
        if (!cartItem) return;
        const id = parseInt(cartItem.dataset.id);
        const item = cart.find(i => i.id === id);
        if (!item) return;

        if (e.target.classList.contains('inc-btn')) {
            item.quantity++;
            saveCart();
        } else if (e.target.classList.contains('dec-btn')) {
            if (item.quantity > 1) {
                item.quantity--;
            } else {
                cart = cart.filter(i => i.id !== id);
            }
            saveCart();
        } else if (e.target.classList.contains('cart-remove')) {
            cart = cart.filter(i => i.id !== id);
            saveCart();
        }
    });

    // КУПИТЬ
    document.getElementById('checkout-btn').addEventListener('click', async () => {
        errorEl.style.display = 'none';
        
        // --- НАЧАЛО ПРОВЕРКИ АДРЕСА ---
        const address = checkoutAddress.value.trim();
        
        // 1. Проверка длины
        if (address.length < 10) {
            errorEl.textContent = 'Адрес слишком короткий. Укажите город, улицу и дом.';
            errorEl.style.display = 'block';
            return;
        }

        // 2. Проверка на наличие цифр (номера дома)
        if (!/\d/.test(address)) {
            errorEl.textContent = 'Укажите номер дома (в адресе должна быть хотя бы одна цифра).';
            errorEl.style.display = 'block';
            return;
        }

        // 3. Проверка на наличие букв
        if (!/[а-яА-ЯёЁa-zA-Z]/.test(address)) {
            errorEl.textContent = 'Адрес должен содержать название города или улицы.';
            errorEl.style.display = 'block';
            return;
        }

        // 4. Проверка на недопустимые символы
        if (!/^[а-яА-ЯёЁa-zA-Z0-9\s\,\.\-\/\№]+$/.test(address)) {
            errorEl.textContent = 'Адрес содержит недопустимые символы.';
            errorEl.style.display = 'block';
            return;
        }
        // --- КОНЕЦ ПРОВЕРКИ АДРЕСА ---

        const btn = document.getElementById('checkout-btn');
        btn.disabled = true;
        btn.textContent = 'Оформление...';

        try {
            const headers = { 'Content-Type': 'application/json' };
            if (token) headers['X-Auth-Token'] = token;

            const res = await fetch('api/create_payment.php', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({ items: cart, address: address })
            });
            
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Ошибка при создании заказа');

            window.location.href = data.payment_url;

        } catch (err) {
            errorEl.textContent = err.message;
            errorEl.style.display = 'block';
            btn.disabled = false;
            btn.textContent = 'Купить';
        }
    });
});
</script>
</body>
</html>
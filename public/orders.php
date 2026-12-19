<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы — Магазин</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Добавим стили для карточек заказов (если их нет в styles.css) */
        .order-card { background: #fff; border: 1px solid #e5e5e5; border-radius: 8px; margin-bottom: 20px; overflow: hidden; }
        .order-header { background: #f9f9f9; padding: 15px 20px; border-bottom: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center; font-size: 14px; color: #444; }
        .order-items { padding: 15px 20px; }
        .order-item { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .order-item:last-child { margin-bottom: 0; }
        .order-item img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #eee; }
        .order-item .no-img { width: 50px; height: 50px; background: #eee; border-radius: 4px; }
        .order-item-info { flex-grow: 1; }
        .order-item-name { font-size: 15px; font-weight: 500; color: #222; }
        .order-item-qty { font-size: 13px; color: #777; margin-top: 3px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container" style="max-width: 800px; margin-top: 40px;">
        <h1 style="margin-bottom: 20px;">Все мои заказы</h1>
        <a href="profile.php" style="display: inline-block; margin-bottom: 20px; color: #0b62c4;">&larr; Назад в профиль</a>

        <div id="orders-container">
            <p>Загрузка...</p>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const token = localStorage.getItem('auth_token');
    const container = document.getElementById('orders-container');

    if (!token) {
        window.location.href = 'login.php';
        return;
    }

    async function loadAllOrders() {
        try {
            // Запрашиваем все заказы (без limit)
            const res = await fetch('api/user_orders.php', {
                headers: { 'X-Auth-Token': token }
            });
            const orders = await res.json();

            if (!res.ok) throw new Error(orders.error || 'Ошибка');

            if (orders.length === 0) {
                container.innerHTML = '<p style="color: #666;">У вас пока нет оплаченных заказов.</p>';
                return;
            }

            let html = '';
            orders.forEach(order => {
                const date = new Date(order.created_at).toLocaleDateString('ru-RU', {
                    day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit'
                });

                html += `
                    <div class="order-card">
                        <div class="order-header">
                            <div>${date}</div>
                            <div style="font-weight: bold; font-size: 18px;">
                                ${(order.amount / 100).toLocaleString('ru-RU')} ₽
                            </div>
                        </div>
                        
                        <div class="order-items">
                            ${order.items.map(item => `
                                <div class="order-item">
                                    ${item.image ? `<img src="${item.image}" alt="${item.name}">` : '<div class="no-img"></div>'}
                                    <div class="order-item-info">
                                        <div class="order-item-name">${item.name}</div>
                                        <div class="order-item-qty">${item.quantity} шт. × ${(item.price / 100).toLocaleString('ru-RU')} ₽</div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        } catch (e) {
            container.innerHTML = '<p style="color: red;">Не удалось загрузить заказы.</p>';
            console.error(e);
        }
    }

    loadAllOrders();
});
</script>
</body>
</html>
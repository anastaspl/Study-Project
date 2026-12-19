<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';

// Оставляем только это!
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) {
    $page = 1;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы — Магазин</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container" style="max-width: 800px; margin-top: 40px;">
        <h1 style="margin-bottom: 20px;">Все мои заказы</h1>
        <a href="profile.php" style="display: inline-block; margin-bottom: 20px; color: #0b62c4;">&larr; Назад в профиль</a>

        <div id="orders-container">
            <p>Загрузка...</p>
        </div>
        
        <!-- Блок пагинации (изначально скрыт) -->
        <div id="pagination-container" class="pagination" style="display: none;"></div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const token = localStorage.getItem('auth_token');
    const container = document.getElementById('orders-container');
    const paginationContainer = document.getElementById('pagination-container');

    if (!token) {
        window.location.href = 'login.php';
        return;
    }

    // Получаем номер страницы из URL с защитой от мусора
    const urlParams = new URLSearchParams(window.location.search);
    let currentPage = parseInt(urlParams.get('page'));
    
    // Если это не число или число меньше 1 — ставим 1
    if (isNaN(currentPage) || currentPage < 1) {
        currentPage = 1;
    }

        async function loadOrders(page) {
        try {
            container.innerHTML = '<p>Загрузка...</p>';
            const res = await fetch(`api/user_orders.php?page=${page}&limit=10`, {
                headers: { 'X-Auth-Token': token }
            });
            const data = await res.json();

            if (!res.ok) throw new Error(data.error || 'Ошибка');

            // 1. СНАЧАЛА ПРОВЕРЯЕМ, СУЩЕСТВУЕТ ЛИ ТАКАЯ СТРАНИЦА
            // Если запрошена страница 999, а всего страниц 2, делаем редирект
            if (page > data.pages && data.pages > 0) {
                window.location.href = 'orders.php?page=1';
                return;
            }

            // 2. ТЕПЕРЬ ПРОВЕРЯЕМ, ЕСТЬ ЛИ ЗАКАЗЫ (только для существующих страниц)
            if (data.items.length === 0) {
                container.innerHTML = '<p style="color: #666;">У вас пока нет оплаченных заказов.</p>';
                paginationContainer.style.display = 'none';
                return;
            }

            let html = '';
            data.items.forEach(order => {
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

            // Рисуем пагинацию
            renderPagination(data.page, data.pages);

        } catch (e) {
            container.innerHTML = '<p style="color: red;">Не удалось загрузить заказы.</p>';
            console.error(e);
        }
    }

    function renderPagination(currentPage, totalPages) {
        if (totalPages <= 1) {
            paginationContainer.style.display = 'none';
            return;
        }

        paginationContainer.style.display = 'flex';
        let html = '';

        // Назад
        if (currentPage > 1) {
            html += `<a href="?page=${currentPage - 1}" class="page-link nav-link">&larr; Назад</a>`;
        } else {
            html += `<span class="page-link nav-link disabled">&larr; Назад</span>`;
        }

        // Первая
        html += `<a href="?page=1" class="page-link ${currentPage === 1 ? 'active' : ''}">1</a>`;

        if (currentPage > 3) html += `<span class="page-dots">...</span>`;

        // Поле ввода
        html += `
            <div class="page-input-wrap">
                <input type="number" id="page-input" class="page-input" min="1" max="${totalPages}" value="${currentPage}">
                <span class="page-total">из ${totalPages}</span>
            </div>
        `;

        if (currentPage < totalPages - 2) html += `<span class="page-dots">...</span>`;

        // Последняя
        html += `<a href="?page=${totalPages}" class="page-link ${currentPage === totalPages ? 'active' : ''}">${totalPages}</a>`;

        // Вперед
        if (currentPage < totalPages) {
            html += `<a href="?page=${currentPage + 1}" class="page-link nav-link">Вперед &rarr;</a>`;
        } else {
            html += `<span class="page-link nav-link disabled">Вперед &rarr;</span>`;
        }

        paginationContainer.innerHTML = html;

        // Обработка Enter в поле ввода страницы
        const pageInput = document.getElementById('page-input');
        if (pageInput) {
            pageInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    const page = parseInt(pageInput.value);
                    if (page >= 1 && page <= totalPages) {
                        window.location.href = `?page=${page}`;
                    }
                }
            });
        }
    }

    loadOrders(currentPage);
});
</script>
</body>
</html>
<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../src/helpers.php';
}
?>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="site-logo">Мой Магазин</a>

        <div class="header-right">
            
            <!-- БЛОК ПОИСКА В ШАПКЕ -->
            <div class="header-search-wrap" id="header-search-wrap">
                <button type="button" id="search-toggle-btn" class="header-search-icon" title="Поиск">
                    🔍
                </button>
                
                <!-- Выпадающая форма поиска (скрыта по умолчанию) -->
                <div class="header-search-form-wrap" id="header-search-form-wrap">
                    <form action="search.php" method="GET" class="header-search-form">
                        <input type="text" id="header-search-input" name="q" placeholder="Поиск товара..." autocomplete="off">
                        <div id="header-suggestions-box" class="suggestions-box header-suggestions"></div>
                    </form>
                </div>
            </div>
            <!-- КОНЕЦ БЛОКА ПОИСКА -->

            <!-- Иконка корзины -->
            <a href="cart.php" class="header-cart-link">
                <span class="cart-icon">🛒</span>
                <span class="cart-count" id="header-cart-count">0</span>
            </a>

            <!-- Блок авторизации -->
            <div id="header-auth-area" class="header-auth">
                <a href="login.php" class="header-btn">Войти</a>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // === ЛОГИКА АВТОРИЗАЦИИ ===
    const authArea = document.getElementById('header-auth-area');
    const token = localStorage.getItem('auth_token');
    const username = localStorage.getItem('auth_username');

    if (authArea) {
        if (token && username) {
            authArea.innerHTML = `
                <div class="user-dropdown">
                    <button class="user-dropdown__btn" id="user-menu-btn">
                        <span class="header-user-icon">👤</span>
                        ${username}
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="user-dropdown__menu" id="user-menu">
                        <a href="profile.php" class="dropdown-item">Личный кабинет</a>
                        <a href="#" class="dropdown-item dropdown-item--danger" id="logout-link">Выйти</a>
                    </div>
                </div>
            `;

            const menuBtn = document.getElementById('user-menu-btn');
            const menu = document.getElementById('user-menu');
            menuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                menu.classList.toggle('show');
            });
            document.addEventListener('click', () => menu.classList.remove('show'));

            document.getElementById('logout-link').addEventListener('click', (e) => {
                e.preventDefault();
                localStorage.removeItem('auth_token');
                localStorage.removeItem('auth_username');
                localStorage.removeItem('auth_privilege');
                window.location.href = 'index.php';
            });
        } else {
            authArea.innerHTML = `<a href="login.php" class="header-btn">Войти</a>`;
        }
    }

    // === СЧЕТЧИК КОРЗИНЫ ===
    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
        const countEl = document.getElementById('header-cart-count');
        if (countEl) {
            countEl.textContent = totalCount;
            countEl.style.display = totalCount > 0 ? 'flex' : 'none';
        }
    }
    updateCartCount();
    window.updateCartCount = updateCartCount;

    // === ЛОГИКА ПОИСКА В ШАПКЕ ===
    const toggleBtn = document.getElementById('search-toggle-btn');
    const formWrap = document.getElementById('header-search-form-wrap');
    const searchInput = document.getElementById('header-search-input');
    const suggestionsBox = document.getElementById('header-suggestions-box');
    let searchTimeout;

    // Открытие/закрытие формы
    if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            formWrap.classList.toggle('show');
            if (formWrap.classList.contains('show')) {
                searchInput.focus();
            } else {
                suggestionsBox.style.display = 'none';
            }
        });

        // Закрытие при клике вне формы
        document.addEventListener('click', (e) => {
            if (!formWrap.contains(e.target) && !toggleBtn.contains(e.target)) {
                formWrap.classList.remove('show');
                suggestionsBox.style.display = 'none';
            }
        });
    }

    // Подсказки при вводе
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.trim();
            clearTimeout(searchTimeout);

            if (q === '') {
                suggestionsBox.style.display = 'none';
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch(`api/search_suggest.php?q=${encodeURIComponent(q)}`)
                    .then(res => res.json())
                    .then(suggestions => {
                        if (suggestions.length === 0) {
                            suggestionsBox.style.display = 'none';
                            return;
                        }
                        
                        suggestionsBox.innerHTML = suggestions.map(item => 
                            `<div class="suggestion-item">${item}</div>`
                        ).join('');
                        suggestionsBox.style.display = 'block';

                        // Клик по подсказке
                        document.querySelectorAll('#header-suggestions-box .suggestion-item').forEach(el => {
                            el.addEventListener('click', () => {
                                searchInput.value = el.textContent;
                                suggestionsBox.style.display = 'none';
                                searchInput.form.submit();
                            });
                        });
                    })
                    .catch(() => suggestionsBox.style.display = 'none');
            }, 300);
        });

        // Отправка формы по нажатию Enter
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && this.value.trim() !== '') {
                searchInput.form.submit();
            }
        });
    }
});
</script>
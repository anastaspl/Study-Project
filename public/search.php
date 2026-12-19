<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/product_repository.php';
require_once __DIR__ . '/../src/helpers.php';

// 1. ФИКС ПУСТЫХ ПАРАМЕТРОВ ЦЕНЫ
$hasEmptyPrice = (isset($_GET['min_price']) && $_GET['min_price'] === '') || 
                 (isset($_GET['max_price']) && $_GET['max_price'] === '');
if ($hasEmptyPrice) {
    $params = $_GET;
    if (isset($params['min_price']) && $params['min_price'] === '') unset($params['min_price']);
    if (isset($params['max_price']) && $params['max_price'] === '') unset($params['max_price']);
    $newUrl = 'search.php?' . http_build_query($params);
    header('Location: ' . $newUrl);
    exit;
}

// 2. Получаем список всех товаров для подсказок
$stmt = db()->query("SELECT name FROM goods_item WHERE quantity > 0 ORDER BY name ASC");
$allProductNames = $stmt->fetchAll(PDO::FETCH_COLUMN);

// 3. Получаем список всех категорий для фильтра
$stmt = db()->query("SELECT id, name FROM categories ORDER BY name ASC");
$allCategories = $stmt->fetchAll();

$query = trim($_GET['q'] ?? '');
$isSearch = isset($_GET['q']);

// 4. Получаем выбранные категории из URL (если есть)
$selectedCategories = $_GET['categories'] ?? [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Поиск товаров</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container">
        <h1 class="category__title">Поиск товаров</h1>

        <form action="search.php" method="GET" class="search-form" id="search-form">
            <div class="search-row">
                <div class="search-input-wrapper">
                    <input type="text" id="search-input" name="q" value="<?= e($query) ?>" placeholder="Введите название" class="search-input" autocomplete="off">
                    <div id="suggestions-box" class="suggestions-box"></div>
                </div>
                <button type="submit" class="search-btn">Найти</button>
            </div>

            <!-- ФИЛЬТР ПО ЦЕНЕ -->
            <div class="search-filters" style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                <label>Цена от:</label>
                <input type="number" name="min_price" value="<?= isset($_GET['min_price']) ? (int)$_GET['min_price'] : '' ?>" placeholder="0" style="width: 80px; padding: 6px;">
                
                <label>до:</label>
                <input type="number" name="max_price" value="<?= isset($_GET['max_price']) ? (int)$_GET['max_price'] : '' ?>" placeholder="99999" style="width: 80px; padding: 6px;">
            </div>

            <!-- ФИЛЬТР ПО КАТЕГОРИЯМ -->
            <div class="search-categories" style="margin-top: 15px; display: flex; gap: 15px; flex-wrap: wrap;">
                <?php foreach ($allCategories as $cat): ?>
                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; font-size: 14px;">
                        <input type="checkbox" name="categories[]" value="<?= (int)$cat['id'] ?>" 
                            <?= in_array((string)$cat['id'], $selectedCategories) ? 'checked' : '' ?>>
                        <?= e($cat['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </form>

        <!-- ВЫВОД РЕЗУЛЬТАТОВ: ТОЛЬКО ЕСЛИ БЫЛ ПОИСК -->
        <?php if ($isSearch): ?>
            <?php
            $min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (int)$_GET['min_price'] : null;
            $max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int)$_GET['max_price'] : null;
            
            // Передаем выбранные категории в функцию
            $result = searchProducts($query, 'newest', 12, 0, $min_price, $max_price, $selectedCategories);
            $products = $result['items'];
            $totalFound = $result['total'];
            ?>

            <?php if (empty($products) && $query !== ''): ?>
                <p class="msg" style="margin-top: 30px; font-size: 18px;">Ничего не найдено.</p>
            <?php elseif (!empty($products)): ?>
                <p style="margin-bottom: 20px; color: #666;">Найдено товаров: <?= $totalFound ?></p>
                
                <div class="product-grid">
                    <?php foreach ($products as $item): ?>
                        <?php include __DIR__ . '/_product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- СКРИПТЫ (НЕ ТРОНУТЫ) -->
    <script>
        const allProducts = <?= json_encode($allProductNames, JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('search-input');
        const box = document.getElementById('suggestions-box');
        
        if (!input || !box) return;

        function showSuggestions(items) {
            if (items.length === 0) {
                box.style.display = 'none';
                return;
            }
            box.innerHTML = items.map(item => 
                `<div class="suggestion-item">${item}</div>`
            ).join('');
            box.style.display = 'block';

            document.querySelectorAll('.suggestion-item').forEach(el => {
                el.addEventListener('click', () => {
                    input.value = el.textContent;
                    box.style.display = 'none';
                    input.form.submit();
                });
            });
        }

        input.addEventListener('focus', function() {
            showSuggestions(allProducts.slice(0, 5));
        });

        input.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            if (q === '') {
                showSuggestions(allProducts.slice(0, 5));
                return;
            }
            const prefix = q.substring(0, 4);
            const filtered = allProducts.filter(name => {
                const n = name.toLowerCase();
                return n.includes(q) || n.startsWith(prefix);
            }).slice(0, 5);

            showSuggestions(filtered);
        });

        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !box.contains(e.target)) {
                box.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>
<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/product_repository.php';
require_once __DIR__ . '/../src/helpers.php';

// Отменяем просроченные заказы
cancelExpiredOrders();

// 1. Получаем номер текущей страницы (по умолчанию 1)
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) {
    $page = 1;
}

$limit = 2; // Количество категорий на одной странице
$offset = ($page - 1) * $limit;

// 2. Получаем данные для пагинации
$totalCategories = getTotalCategoriesCount();
$totalPages = ceil($totalCategories / $limit);

// 3. Получаем сами категории для текущей страницы
$categories = getCategoriesPaginated($limit, $offset);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Тёплый Угол</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include __DIR__ . '/_header.php'; ?>

    <div class="container">
        <h1 class="category__title">Все категории</h1>

        <?php if (empty($categories)): ?>
            <p class="msg">Категорий пока нет.</p>
        <?php else: ?>
            
            <?php foreach ($categories as $category): ?>
                <?php 
                // Получаем товары для категории (по 4 штуки)
                $products = findProductsByCategoryId((int)$category['id'], 4);
                ?>
                
                <section class="home-category">
                    <h2 class="category__title" style="font-size: 24px; margin-bottom: 16px;">
                        <a href="category.php?id=<?= (int)$category['id'] ?>">
                            <?= e($category['name']) ?>
                        </a>
                    </h2>

                    <?php if (count($products) > 0): ?>
                        <div class="product-grid">
                            <?php foreach ($products as $item): ?>
                                <?php include __DIR__ . '/_product_card.php'; ?>
                            <?php endforeach; ?>
                        </div>
                        
                        <div style="text-align: right; margin-top: 15px;">
                            <a href="category.php?id=<?= (int)$category['id'] ?>" class="header-btn" style="background: #fff; color: #0b62c4; border: 1px solid #0b62c4;">
                                Смотреть все товары &rarr;
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="msg">В этой категории пока нет товаров.</p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <!-- БЛОК ПАГИНАЦИИ -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <!-- Кнопка "Назад" -->
                    <?php if ($page > 1): ?>
                        <a href="index.php?page=<?= $page - 1 ?>" class="page-link nav-link">&larr; Назад</a>
                    <?php else: ?>
                        <span class="page-link nav-link disabled">&larr; Назад</span>
                    <?php endif; ?>

                    <!-- Первая страница -->
                    <a href="index.php?page=1" class="page-link <?= $page === 1 ? 'active' : '' ?>">1</a>

                    <!-- Многоточие, если текущая страница далеко от начала -->
                    <?php if ($page > 3): ?>
                        <span class="page-dots">...</span>
                    <?php endif; ?>

                    <!-- Поле для ввода номера страницы -->
                    <div class="page-input-wrap">
                        <input type="number" id="page-input" class="page-input" min="1" max="<?= $totalPages ?>" value="<?= $page ?>" title="Введите номер страницы и нажмите Enter">
                        <span class="page-total">из <?= $totalPages ?></span>
                    </div>

                    <!-- Многоточие, если текущая страница далеко от конца -->
                    <?php if ($page < $totalPages - 2): ?>
                        <span class="page-dots">...</span>
                    <?php endif; ?>

                    <!-- Последняя страница -->
                    <a href="index.php?page=<?= $totalPages ?>" class="page-link <?= $page === $totalPages ? 'active' : '' ?>"><?= $totalPages ?></a>

                    <!-- Кнопка "Вперед" -->
                    <?php if ($page < $totalPages): ?>
                        <a href="index.php?page=<?= $page + 1 ?>" class="page-link nav-link">Вперед &rarr;</a>
                    <?php else: ?>
                        <span class="page-link nav-link disabled">Вперед &rarr;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
	    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pageInput = document.getElementById('page-input');
            if (pageInput) {
                pageInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        const page = parseInt(pageInput.value);
                        const maxPages = parseInt(pageInput.getAttribute('max'));
                        
                        if (page >= 1 && page <= maxPages) {
                            window.location.href = `index.php?page=${page}`;
                        } else {
                            alert(`Введите число от 1 до ${maxPages}`);
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
</body>
</html>
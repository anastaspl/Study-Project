<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/product_repository.php';
require_once __DIR__ . '/../src/helpers.php';

// 1. Получаем ID категории из URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

$category = null;
$products = [];

if ($id !== false && $id !== null) {
    try {
        $category = findCategoryById((int)$id);
        if ($category) {
            $products = findProductsByCategoryId((int)$id);
        }
    } catch (Throwable $e) {
        error_log((string)$e);
    }
}

http_response_code($category ? 200 : 404);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $category ? e($category['name']) : 'Категория не найдена' ?> — Магазин</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
	<!-- ВСТАВЛЯЕМ ШАПКУ -->
	<?php include __DIR__ . '/_header.php'; ?>
	<div class="container">
	<?php if (!$category): ?>
		<p class="msg">Категория не найдена</p>
	<?php else: ?>
		
		<!-- Хлебные крошки -->
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a href="index.php">Главная</a>
			<span class="sep">/</span>
			<span><?= e($category['name']) ?></span>
		</nav>

		<!-- Заголовок категории -->
		<h1 class="category__title"><?= e($category['name']) ?></h1>

		<!-- Сетка товаров -->
		<?php if (count($products) > 0): ?>
					<div class="product-grid">
				<?php foreach ($products as $item): ?>
					<?php include __DIR__ . '/_product_card.php'; ?>
				<?php endforeach; ?>
			</div>
		<?php else: ?>
			<p class="msg">В этой категории пока нет товаров.</p>
		<?php endif; ?>

	<?php endif; ?>
	</div>
</body>
</html>
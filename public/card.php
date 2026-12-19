<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/product_repository.php';
require_once __DIR__ . '/../src/helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

$product = null;
if ($id !== false && $id !== null) {
    try {
        $product = findProductById((int)$id);
    } catch (Throwable $e) {
        error_log((string)$e);
    }
}

http_response_code($product ? 200 : 404);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $product ? e($product['name']) : 'Товар не найден' ?> — Магазин</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
	<!-- ВСТАВЛЯЕМ ШАПКУ -->
	<?php include __DIR__ . '/_header.php'; ?>
	<div class="container">
	<?php if (!$product): ?>
		<p class="msg">Товар не найден</p>
	<?php else: ?>
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a href="index.php">Главная</a>
			<span class="sep">/</span>
			<?php if ($product['category']): ?>
				<a href="category.php?id=<?= (int)$product['category']['id'] ?>">
					<?= e($product['category']['name']) ?>
				</a>
			<?php else: ?>
				<span>Без категории</span>
			<?php endif; ?>
			<span class="sep">/</span>
			<span><?= e($product['name']) ?></span>
		</nav>

		<?php
		// Находим главное фото
		$photos    = $product['photos'];
		$mainPhoto = null;
		
		foreach ($photos as $p) {
			if ($p['isMain']) { $mainPhoto = $p; break; }
		}
		// Если главное не задано, берем просто первое
		if (!$mainPhoto && count($photos) > 0) {
			$mainPhoto = $photos[0];
		}
		?>

		<article class="product">
			<div class="product__gallery">
				<!-- Большое фото -->
				<?php if ($mainPhoto): ?>
					<img
						id="main-photo"
						class="product__image"
						src="<?= e($mainPhoto['img']) ?>"
						alt="<?= e($product['name']) ?>"
					>
				<?php else: ?>
					<div class="product__image product__image--empty">Нет фото</div>
				<?php endif; ?>

				<!-- Миниатюры (выводим ВСЕ фото) -->
				<?php if (count($photos) > 0): ?>
					<div class="product__thumbs">
						<?php foreach ($photos as $i => $p): ?>
							<button
								type="button"
								class="product__thumb <?= $p['id'] === $mainPhoto['id'] ? 'product__thumb--active' : '' ?>"
								data-src="<?= e($p['img']) ?>"
								title="Фото <?= $i + 1 ?>"
							>
								<img src="<?= e($p['img']) ?>" alt="">
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="product__info">
				<h1 class="product__name"><?= e($product['name']) ?></h1>

				<?php if ($product['category']): ?>
					<p class="product__category">
						Категория:
						<a href="category.php?id=<?= (int)$product['category']['id'] ?>">
							<?= e($product['category']['name']) ?>
						</a>
					</p>
				<?php endif; ?>

				<p class="product__price">
					<?= e(formatPrice($product['price'])) ?><span class="currency">₽</span>
				</p>

				<p class="product__stock">
					<?php if ($product['inStock']): ?>
						В наличии: <?= (int)$product['quantity'] ?> шт.
					<?php else: ?>
						Нет в наличии
					<?php endif; ?>
				</p>

				<div id="cart-action-area" data-id="<?= (int)$product['id'] ?>" data-max="<?= (int)$product['quantity'] ?>">
					<!-- Кнопка "Добавить в корзину" (показывается по умолчанию) -->
					<button 
						class="product__buy" 
						type="button" 
						id="add-to-cart-btn" 
						<?= $product['inStock'] ? '' : 'disabled' ?>
					>
						<?= $product['inStock'] ? 'Добавить в корзину' : 'Нет в наличии' ?>
					</button>

					<!-- Блок с количеством (скрыт по умолчанию) -->
					<div class="product__cart-controls" id="cart-controls" style="display: none;">
						<button type="button" class="cart-btn" id="decrease-btn">-</button>
						<span class="product__cart-qty" id="cart-qty-display">0</span>
						<button type="button" class="cart-btn" id="increase-btn">+</button>
						<span class="product__cart-status">в корзине</span>
					</div>
				</div>
			</div>
		</article>

		<!-- Подключение скрипта -->
		<script src="product.js"></script>
	<?php endif; ?>
	</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const actionArea = document.getElementById('cart-action-area');
    if (!actionArea) return;

    const productId = parseInt(actionArea.dataset.id);
    const maxQty = parseInt(actionArea.dataset.max);
    
    const addBtn = document.getElementById('add-to-cart-btn');
    const controlsBlock = document.getElementById('cart-controls');
    const qtyDisplay = document.getElementById('cart-qty-display');
    const decBtn = document.getElementById('decrease-btn');
    const incBtn = document.getElementById('increase-btn');

    // 1. Проверяем, есть ли товар уже в корзине при загрузке страницы
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    let currentItem = cart.find(item => item.id === productId);
    
    if (currentItem && currentItem.quantity > 0) {
        showControls(currentItem.quantity);
    }

    // Функция сохранения в localStorage
    function saveCart() {
        localStorage.setItem('cart', JSON.stringify(cart));
        if (window.updateCartCount) window.updateCartCount(); // Обновляем счетчик в шапке
    }

    // Функция отрисовки блока с кнопками +/-
    function showControls(qty) {
        addBtn.style.display = 'none';
        controlsBlock.style.display = 'flex';
        qtyDisplay.textContent = qty;

        // Блокируем кнопку "+", если достигли лимита на складе
        if (qty >= maxQty) {
            incBtn.disabled = true;
        } else {
            incBtn.disabled = false;
        }
    }

    // Функция отрисовки кнопки "Добавить"
    function showAddButton() {
        addBtn.style.display = 'inline-block';
        controlsBlock.style.display = 'none';
    }

    // Добавление товара
    addBtn.addEventListener('click', () => {
        currentItem = cart.find(item => item.id === productId);
        if (!currentItem) {
            currentItem = { id: productId, quantity: 1 };
            cart.push(currentItem);
        } else {
            currentItem.quantity = 1;
        }
        saveCart();
        showControls(currentItem.quantity);
    });

    // Увеличение количества
    incBtn.addEventListener('click', () => {
        if (currentItem.quantity < maxQty) {
            currentItem.quantity++;
            saveCart();
            showControls(currentItem.quantity);
        }
    });

    // Уменьшение количества
    decBtn.addEventListener('click', () => {
        if (currentItem.quantity > 1) {
            currentItem.quantity--;
            saveCart();
            showControls(currentItem.quantity);
        } else {
            // Если количество стало 0, удаляем из корзины
            cart = cart.filter(item => item.id !== productId);
            saveCart();
            showAddButton();
        }
    });
});
</script>
</body>
</html>
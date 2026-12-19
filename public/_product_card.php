<?php
// Этот файл ожидает, что переменная $item уже существует
if (empty($item['id']) || empty($item['name'])) {
    return; 
}
?>
<a href="card.php?id=<?= (int)$item['id'] ?>" class="product-card">
    <div class="product-card__image-wrap">
        <?php if (!empty($item['main_image'])): ?>
            <img 
                src="<?= e($item['main_image']) ?>" 
                alt="<?= e($item['name']) ?>" 
                class="product-card__image"
            >
        <?php else: ?>
            <div class="product-card__image-empty">Нет фото</div>
        <?php endif; ?>
    </div>
    <div class="product-card__body">
        <h2 class="product-card__name"><?= e($item['name']) ?></h2>
        <p class="product-card__price">
            <?= e(formatPrice($item['price'])) ?><span class="currency">₽</span>
        </p>
    </div>
</a>
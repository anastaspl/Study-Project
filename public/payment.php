<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
if (!$orderId) {
    die('Неверный номер заказа');
}

// Получаем данные заказа из БД
$stmt = db()->prepare('SELECT amount, status FROM orders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Заказ не найден');
}

if ($order['status'] !== 'pending') {
    die('Этот заказ уже оплачен или отменен.');
}

$amount = $order['amount'] / 100; // Переводим копейки в рубли для отображения
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оплата заказа — Банк</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* ... стили из прошлого шага ... */
        .payment-box { max-width: 400px; margin: 100px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: center; }
        .pay-btn { width: 100%; padding: 12px; background: #2e7d32; color: #fff; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        .pay-btn:disabled { background: #ccc; }
        .cancel-btn { display: inline-block; margin-top: 15px; color: #d32f2f; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body style="background: #f0f2f5;">
    <div class="payment-box">
        <h2>Оплата заказа #<?= $orderId ?></h2>
        <p>К оплате: <strong><?= number_format($amount, 2, '.', ' ') ?> ₽</strong></p>
        <p style="font-size: 12px; color: #666;">Имитация платежного шлюза</p>

        <button id="pay-btn" class="pay-btn">Оплатить</button>
        <button id="cancel-btn" class="cancel-btn">Отменить платеж</button>
    </div>

<script>
document.getElementById('pay-btn').addEventListener('click', async (e) => {
    const btn = e.target;
    btn.disabled = true;
    btn.textContent = 'Обработка...';

    try {
        // Отправляем запрос на подтверждение оплаты
        const res = await fetch('api/payment_webhook.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: <?= $orderId ?> })
        });

        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Ошибка оплаты');

        alert('Оплата прошла успешно!');
        localStorage.removeItem('cart'); // Очищаем корзину
        window.location.href = 'index.php';

    } catch (err) {
        alert('Ошибка: ' + err.message);
        btn.disabled = false;
        btn.textContent = 'Оплатить';
    }
});

document.getElementById('cancel-btn').addEventListener('click', async () => {
    if (!confirm('Вы уверены, что хотите отменить оплату?')) return;

    try {
        await fetch('api/cancel_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: <?= $orderId ?> })
        });
        // Возвращаемся в корзину
        window.location.href = 'cart.php';
    } catch (e) {
        alert('Ошибка при отмене заказа');
    }
});
</script>
</body>
</html>
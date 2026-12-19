<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$orderId = (int)($data['order_id'] ?? 0);

if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Неверный ID заказа']);
    exit;
}

$pdo = db();
$pdo->beginTransaction();

try {
    // 1. Блокируем заказ, чтобы не было двойной оплаты
    $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Заказ не найден.");
    }
    if ($order['status'] === 'paid') {
        throw new Exception("Этот заказ уже был оплачен ранее.");
    }
    if ($order['status'] !== 'pending') {
        throw new Exception("Невозможно оплатить заказ в статусе: " . $order['status']);
    }

    // 2. Получаем состав заказа
    $stmt = $pdo->prepare('SELECT goods_id, quantity, price FROM order_items WHERE order_id = :id');
    $stmt->execute([':id' => $orderId]);
    $orderItems = $stmt->fetchAll();

    // 3. Проверяем остатки (вдруг кто-то купил, пока мы висели на странице оплаты)
    foreach ($orderItems as $item) {
        $stmt = $pdo->prepare('SELECT name, quantity FROM goods_item WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $item['goods_id']]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception("Товар с ID {$item['goods_id']} был удален.");
        }
        if ($product['quantity'] < $item['quantity']) {
            throw new Exception("Товара «{$product['name']}» не хватает на складе (осталось: {$product['quantity']}). Оплата отменена.");
        }
    }

    // 4. Списываем товары
    $stmt = $pdo->prepare('UPDATE goods_item SET quantity = quantity - :qty WHERE id = :id');
    foreach ($orderItems as $item) {
        $stmt->execute([':qty' => $item['quantity'], ':id' => $item['goods_id']]);
    }

    // 5. Меняем статус заказа на "оплачен"
    $stmt = $pdo->prepare('UPDATE orders SET status = "paid" WHERE id = :id');
    $stmt->execute([':id' => $orderId]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Оплата прошла успешно']);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
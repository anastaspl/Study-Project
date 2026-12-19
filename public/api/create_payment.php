<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/jwt_helper.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$items = $data['items'] ?? [];
$address = trim($data['address'] ?? '');

// Проверка адреса
if (mb_strlen($address) < 5) {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите корректный адрес доставки']);
    exit;
}

if (empty($items)) {
    http_response_code(400);
    echo json_encode(['error' => 'Корзина пуста']);
    exit;
}

$userId = null;
//$token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
$token = getCustomHeader('X-Auth-Token'); // Вместо $_SERVER['HTTP_X_AUTH_TOKEN']
if ($token !== '') {
    // Секретный ключ должен совпадать с тем, что в auth_check.php
    $secretKey = 'your-very-secret-jwt-key-12345'; 
    $decoded = jwtDecode($token, $secretKey);
    if ($decoded && isset($decoded['sub'])) {
        $userId = (int)$decoded['sub'];
    }
}

$pdo = db();
$pdo->beginTransaction();

try {
    $totalAmount = 0;
    $validItems = [];

    // Проверяем товары и считаем сумму
    foreach ($items as $item) {
        $id = (int)($item['id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 0);

        if ($id <= 0 || $qty <= 0) continue;

        $stmt = $pdo->prepare('SELECT name, quantity, price FROM goods_item WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception("Товар с ID $id не найден.");
        }
        if ($product['quantity'] < $qty) {
            throw new Exception("Товара «{$product['name']}» не хватает на складе (осталось: {$product['quantity']}).");
        }

        $totalAmount += $product['price'] * $qty;
        $validItems[] = [
            'id' => $id,
            'quantity' => $qty,
            'price' => (int)$product['price']
        ];
    }

    if (empty($validItems)) {
        throw new Exception("Нет валидных товаров для заказа.");
    }

    // Создаем заказ (добавили address)
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, amount, address, status) VALUES (:user_id, :amount, :address, "pending")');
    $stmt->execute([
        ':user_id' => $userId,
        ':amount'  => $totalAmount,
        ':address' => $address
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // Сохраняем состав заказа
    $stmt = $pdo->prepare('INSERT INTO order_items (order_id, goods_id, quantity, price) VALUES (:order_id, :goods_id, :quantity, :price)');
    foreach ($validItems as $vItem) {
        $stmt->execute([
            ':order_id' => $orderId,
            ':goods_id' => $vItem['id'],
            ':quantity' => $vItem['quantity'],
            ':price'    => $vItem['price']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'payment_url' => 'payment.php?order_id=' . $orderId,
		'order_id' => $orderId
    ]);

} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
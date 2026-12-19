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

try {
    // Меняем статус только если заказ еще не оплачен (pending)
    $stmt = db()->prepare('UPDATE orders SET status = "cancelled" WHERE id = :id AND status = "pending"');
    $stmt->execute([':id' => $orderId]);
    
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка при отмене заказа']);
}
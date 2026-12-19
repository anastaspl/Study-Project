<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

$user = requireAuth();
$userId = $user['sub'];

// Если передан параметр limit — ограничиваем количество
$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
if (!$limit || $limit < 1) {
    $limit = null; // Если не передан — грузим все
}

try {
    $orders = getUserOrders((int)$userId, $limit);
    echo json_encode($orders, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    error_log((string)$e);
    echo json_encode(['error' => 'Ошибка сервера при загрузке заказов']);
}
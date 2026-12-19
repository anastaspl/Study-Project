<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

$user = requireAuth();
$userId = (int)$user['sub'];

// Настройки пагинации
$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
if (!$limit || $limit < 1) {
    $limit = 10; // По умолчанию 10 (для страницы orders.php)
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $limit;

try {
    // Получаем общее количество заказов
    $total = getUserOrdersCount($userId);
    
    // Получаем заказы для текущей страницы
    $orders = getUserOrders($userId, $limit, $offset);
    
    // Возвращаем JSON с данными и мета-информацией для пагинации
    echo json_encode([
        'items' => $orders,
        'total' => $total,
        'page' => $page,
        'pages' => ceil($total / $limit)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    error_log((string)$e);
    echo json_encode(['error' => 'Ошибка сервера при загрузке заказов']);
}
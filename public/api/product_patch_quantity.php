<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php'; // <--- Подключаем нашу защиту

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token'); // <--- Разрешаем наш кастомный заголовок

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use PATCH.']);
    exit;
}

// ===== ПРОВЕРКА ТОКЕНА И ПРАВ (одной строчкой) =====
requireAdmin(); 
// ===================================================

// Получаем ID из URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product id']);
    exit;
}

// Читаем JSON из тела запроса
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data) || !array_key_exists('quantity', $data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Field "quantity" is required']);
    exit;
}

// Валидация количества
$quantity = $data['quantity'];
if (!is_int($quantity) && !ctype_digit((string)$quantity)) {
    http_response_code(400);
    echo json_encode(['error' => 'Quantity must be an integer']);
    exit;
}

$quantity = (int)$quantity;
if ($quantity < 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Quantity must be non-negative']);
    exit;
}

try {
    $updated = updateProductQuantity((int)$id, $quantity);

    if ($updated) {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Quantity updated']);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Product not found']);
    }
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error while updating quantity']);
}
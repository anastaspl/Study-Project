<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Обработка CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Разрешаем только метод PUT
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use PUT.']);
    exit;
}

requireAdmin();

// Получаем ID из URL (?id=1)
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

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON format']);
    exit;
}

// Валидация (такая же, как при создании)
$name     = trim($data['name'] ?? '');
$quantity = isset($data['quantity']) ? (int)$data['quantity'] : null;
$price    = isset($data['price']) ? (int)$data['price'] : null;

if ($name === '' || $quantity === null || $price === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Fields "name", "quantity" and "price" are required']);
    exit;
}

if ($quantity < 0 || $price < 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Quantity and price must be non-negative integers']);
    exit;
}

$categoryIds = $data['category_ids'] ?? [];
if (!is_array($categoryIds)) {
    http_response_code(400);
    echo json_encode(['error' => 'category_ids must be an array of integers']);
    exit;
}
$categoryIds = array_map('intval', $categoryIds);

$photos = $data['photos'] ?? [];
if (!is_array($photos)) {
    http_response_code(400);
    echo json_encode(['error' => 'photos must be an array of strings']);
    exit;
}

$mainIndex = null;
if (isset($data['main_image_index'])) {
    $mainIndex = (int)$data['main_image_index'];
    if ($mainIndex < 0 || $mainIndex >= count($photos)) {
        http_response_code(400);
        echo json_encode(['error' => 'main_image_index is out of bounds']);
        exit;
    }
}

// Вызываем репозиторий
try {
    $updated = updateProduct((int)$id, [
        'name'             => $name,
        'quantity'         => $quantity,
        'price'            => $price,
        'photos'           => $photos,
        'main_image_index' => $mainIndex,
        'category_ids'     => $categoryIds
    ]);

    if ($updated) {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Product updated']);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Product not found']);
    }

} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error while updating product']);
}
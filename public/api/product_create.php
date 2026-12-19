<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Обработка preflight-запроса (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use POST.']);
    exit;
}

requireAdmin(); // Проверяем токен и права

// Читаем "сырое" тело запроса (туда Postman кладет JSON)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

// 1. Базовая валидация JSON
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON format']);
    exit;
}

// 2. Валидация обязательных полей товара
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

// 3. Валидация категорий (должен быть массив ID)
$categoryIds = $data['category_ids'] ?? [];
if (!is_array($categoryIds)) {
    http_response_code(400);
    echo json_encode(['error' => 'category_ids must be an array of integers']);
    exit;
}
$categoryIds = array_map('intval', $categoryIds); // Принудительно делаем из всех чисел int

// 4. Валидация картинок (должен быть массив строк)
$photos = $data['photos'] ?? [];
if (!is_array($photos)) {
    http_response_code(400);
    echo json_encode(['error' => 'photos must be an array of strings (paths)']);
    exit;
}

// 5. Индекс главной картинки
$mainIndex = null;
if (isset($data['main_image_index'])) {
    $mainIndex = (int)$data['main_image_index'];
    // Если передан индекс, но такого фото нет в массиве — ругаемся
    if ($mainIndex < 0 || $mainIndex >= count($photos)) {
        http_response_code(400);
        echo json_encode(['error' => 'main_image_index is out of bounds']);
        exit;
    }
}

// 6. Передаем в репозиторий
try {
    $newId = createProduct([
        'name'             => $name,
        'quantity'         => $quantity,
        'price'            => $price,
        'photos'           => $photos,
        'main_image_index' => $mainIndex,
        'category_ids'     => $categoryIds
    ]);

    // Успешно создано — отдаем код 201 Created и ID нового товара
    http_response_code(201);
    echo json_encode(['success' => true, 'id' => $newId], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error while creating product']);
}
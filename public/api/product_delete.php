<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/product_repository.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Обработка preflight-запроса (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Разрешаем только метод DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use DELETE.']);
    exit;
}

requireAdmin();

// Получаем ID из адресной строки (?id=2)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product id']);
    exit;
}

try {
    $deleted = deleteProduct((int)$id);
    
    if ($deleted) {
        // Успешно удалено
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Product deleted']);
    } else {
        // Товар с таким ID не найден (например, уже удален)
        http_response_code(404);
        echo json_encode(['error' => 'Product not found']);
    }
} catch (Throwable $e) {
    http_response_code(500);
	echo json_encode(['error' => 'Internal server error while deleting product']);
    // ВРЕМЕННО выводим саму ошибку в JSON, чтобы понять, в чем дело
   // echo json_encode([
   //     'error' => 'Internal server error', 
   //     'message' => $e->getMessage(),
   //     'file' => $e->getFile(),
   //     'line' => $e->getLine()
   // ]);

}
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/jwt_helper.php';
require_once __DIR__ . '/../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

// Получаем ID пользователя (можно передать его в заголовке или получить из старого токена, даже если он истек)
$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid user id']);
    exit;
}

// Проверяем, что такой пользователь вообще существует
$stmt = db()->prepare('SELECT user_id, privilege FROM users WHERE user_id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}

// Выдаем новый токен (на 10 лет для обычных, на 1 час для админов)
$secretKey = $_ENV['JWT_SECRET_KEY'];
$privilege = (int)$user['privilege'];
$ttl = ($privilege === 0) ? 315360000 : 3600;

$jwt = jwtEncode([
    'sub'       => (int)$user['user_id'],
    'privilege' => $privilege
], $secretKey, $ttl);

echo json_encode(['token' => $jwt]);
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

// Используем requireAuth (для обычных пользователей)
$user = requireAuth(); 
$userId = $user['sub']; 

$stmt = db()->prepare('SELECT username, email, address FROM users WHERE user_id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$profile = $stmt->fetch();

if (!$profile) {
    http_response_code(404);
    echo json_encode(['error' => 'Пользователь не найден']);
    exit;
}

echo json_encode($profile);
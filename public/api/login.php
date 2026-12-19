<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/jwt_helper.php'; // Наш самописный хелпер
require_once __DIR__ . '/../../src/env.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use POST.']);
    exit;
}

// Читаем JSON из тела запроса
$data = json_decode(file_get_contents('php://input'), true);

// В вашей таблице поле называется username, поэтому ждем его
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if ($username === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Fields "username" and "password" are required']);
    exit;
}

// Ищем пользователя в БД по вашему полю username
$stmt = db()->prepare('SELECT user_id, password, privilege FROM users WHERE username = :username LIMIT 1');
$stmt->execute([':username' => $username]);
$user = $stmt->fetch();

// Проверяем пароль (password_verify сравнивает открытый пароль с хешем из БД)
if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid username or password']);
    exit;
}

// Секретный ключ (тот же, что и в product_patch_quantity.php)
$secretKey = $_ENV['JWT_SECRET_KEY'] ?? '';

// Генерируем токен, записывая в него ID и уровень доступа (privilege)
$jwt = jwtEncode([
    'sub'       => (int)$user['user_id'], // ID пользователя из вашей БД
    'privilege' => (int)$user['privilege'] // 0 или 1
], $secretKey, 3600); // Токен живет 1 час (3600 секунд)

http_response_code(200);
echo json_encode([
    'success' => true,
    'token'   => $jwt,
    'user'    => [
        'id'        => (int)$user['user_id'],
        'username'  => $username,
        'privilege' => (int)$user['privilege']
    ]
]);
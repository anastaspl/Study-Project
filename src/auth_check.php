<?php
declare(strict_types=1);

require_once __DIR__ . '/jwt_helper.php';
require_once __DIR__ . '/env.php';

function getCustomHeader(string $name): string
{
    $name = strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER['HTTP_' . $name])) {
        return $_SERVER['HTTP_' . $name];
    }
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtoupper(str_replace('-', '_', $key)) === $name) {
                return $value;
            }
        }
    }
    return '';
}

/**
 * Проверяет наличие и валидность токена в заголовке X-Auth-Token.
 * Если токена нет, он невалиден или у пользователя нет прав (privilege != 1),
 * скрипт прерывается с ошибкой 401/403 и выводит JSON.
 * 
 * @return array Расшифрованные данные пользователя (например, ['sub' => 1, 'privilege' => 1])
 */
 
 // ===== ПРОВЕРКА JWT (через кастомный заголовок X-Auth-Token) =====
//Нужно для авторизации на лок сервере, на реальном нужен код ниже, закомеченный
function requireAdmin(): array
{
    // Ваш секретный ключ
    $secretKey = $_ENV['JWT_SECRET_KEY'] ?? '';
    
    // Получаем токен из кастомного заголовка
    //$token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
	$token = getCustomHeader('X-Auth-Token'); // <-- ВОТ ТАК

    if ($token === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Missing X-Auth-Token header']);
        exit;
    }

    // Декодируем токен
    $decoded = jwtDecode($token, $secretKey);

    if ($decoded === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }

    // Проверяем права (privilege === 1)
    if (($decoded['privilege'] ?? 0) !== 1) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied. Admin privileges required.']);
        exit;
    }

    return $decoded;
}

// ===== ПРОВЕРКА JWT =====
/*function requireAdmin(): array
{
$secretKey = 'your-very-secret-jwt-key-12345'; 
$authHeader = '';

// 1. Пытаемся взять заголовок стандартным способом
if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
} 
// 2. Если Apache/PHP "съел" заголовок, ищем его в запасных вариантах
elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
} 
// 3. Некоторые локальные серверы (например, встроенный в PHP или Ampps) 
// передают его через getallheaders()
elseif (function_exists('getallheaders')) {
    $headers = getallheaders();
    foreach ($headers as $key => $value) {
        if (strtolower($key) === 'authorization') {
            $authHeader = $value;
            break;
        }
    }
}

// Проверяем, что заголовок передан в формате "Bearer <токен>"
if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(['error' => 'Missing or invalid Authorization header']);
    exit;
}

$token = $matches[1];
$decoded = jwtDecode($token, $secretKey);

if ($decoded === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or expired token']);
    exit;
}

// Проверяем права (privilege)
if (($decoded['privilege'] ?? 0) !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Admin role required.']);
    exit;
}
}*/

/**
 * Проверяет только наличие и валидность токена.
 * Подходит для обычных авторизованных пользователей (не админов).
 * 
 * @return array Расшифрованные данные пользователя
 */
function requireAuth(): array
{
    $secretKey = $_ENV['JWT_SECRET_KEY'];
    //$token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
	$token = getCustomHeader('X-Auth-Token'); // <-- ВОТ ТАК

    if ($token === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Missing X-Auth-Token header']);
        exit;
    }

    $decoded = jwtDecode($token, $secretKey);

    if ($decoded === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }

    return $decoded;
}
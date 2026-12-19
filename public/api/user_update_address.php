<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

try {
// Используем requireAuth (для обычных пользователей)
$user = requireAuth();
$userId = $user['sub']; 

$data = json_decode(file_get_contents('php://input'), true);
$address = trim($data['address'] ?? '');

$address = trim($data['address'] ?? '');

// 1. Проверка на минимальную длину и наличие букв/цифр
if (mb_strlen($address) < 10) {
    http_response_code(400);
    echo json_encode(['error' => 'Адрес слишком короткий. Укажите город, улицу и дом.']);
    exit;
}

// 2. Проверка на допустимые символы (буквы, цифры, пробелы, запятые, точки, дефисы)
// Регулярное выражение разрешает русские и английские буквы, цифры и стандартные знаки препинания.
if (!preg_match('/^[а-яА-ЯёЁa-zA-Z0-9\s\,\.\-\/\№]+$/u', $address)) {
    http_response_code(400);
    echo json_encode(['error' => 'Адрес содержит недопустимые символы.']);
    exit;
}

// 3. Проверка, что в адресе есть хотя бы одна цифра (номер дома)
if (!preg_match('/\d/', $address)) {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите номер дома (в адресе должна быть хотя бы одна цифра).']);
    exit;
}

// 4. Проверка, что в адресе есть хотя бы одна буква (название города/улицы)
if (!preg_match('/[а-яА-ЯёЁa-zA-Z]/u', $address)) {
    http_response_code(400);
    echo json_encode(['error' => 'Адрес должен содержать название города или улицы.']);
    exit;
}

$stmt = db()->prepare('UPDATE users SET address = :address WHERE user_id = :id');
$stmt->execute([':address' => $address, ':id' => $userId]);

echo json_encode(['success' => true, 'message' => 'Адрес сохранен']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'PHP Error', 
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
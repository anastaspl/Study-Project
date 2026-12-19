<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';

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

$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$confirm  = $data['password_confirm'] ?? '';

// --- 1. ВАЛИДАЦИЯ ИМЕНИ ПОЛЬЗОВАТЕЛЯ ---
// Разрешены: буквы (рус/англ), пробелы, _, -, . 
// Запрещены: любые другие спецсимволы, цифры (если хотите разрешить цифры, добавьте 0-9 в квадратные скобки)
if (mb_strlen($username) < 2 || mb_strlen($username) > 30) {
    http_response_code(400);
    echo json_encode(['error' => 'Имя пользователя должно быть от 2 до 30 символов.']);
    exit;
}
if (trim($username) === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Имя пользователя не может состоять только из пробелов.']);
    exit;
}
if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s_.-]+$/u', $username)) {
    http_response_code(400);
    echo json_encode(['error' => 'Имя пользователя содержит недопустимые символы. Разрешены только буквы, пробел, _, -, .']);
    exit;
}

// --- 2. ВАЛИДАЦИЯ EMAIL ---
// Используем встроенный фильтр PHP, он поддерживает кириллические домены, но требует, 
// чтобы домен имел точку (например, .ru, .рф).
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный email. Убедитесь, что указан домен (например, .ru или .com).']);
    exit;
}

// --- 3. ВАЛИДАЦИЯ ПАРОЛЯ ---
if (mb_strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Пароль должен содержать минимум 8 символов.']);
    exit;
}
// Проверяем наличие хотя бы одной заглавной буквы (латиница или кириллица)
if (!preg_match('/[A-ZА-ЯЁ]/u', $password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Пароль должен содержать хотя бы одну заглавную букву.']);
    exit;
}
// Проверяем наличие хотя бы одной цифры
if (!preg_match('/\d/', $password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Пароль должен содержать хотя бы одну цифру.']);
    exit;
}
// Проверяем наличие хотя бы одного спецсимвола
if (!preg_match('/[^a-zA-Zа-яА-ЯёЁ0-9]/u', $password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Пароль должен содержать хотя бы один специальный символ (например, !@#$%^&*).']);
    exit;
}

// Подтверждение пароля
if ($password !== $confirm) {
    http_response_code(400);
    echo json_encode(['error' => 'Пароли не совпадают.']);
    exit;
}

// --- 4. ПРОВЕРКА НА УНИКАЛЬНОСТЬ ---
$stmt = db()->prepare('SELECT user_id FROM users WHERE username = :username OR email = :email LIMIT 1');
$stmt->execute([':username' => $username, ':email' => $email]);
if ($stmt->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Пользователь с таким именем или email уже существует.']);
    exit;
}

// --- 5. СОХРАНЕНИЕ ---
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = db()->prepare('
        INSERT INTO users (username, email, password, privilege) 
        VALUES (:username, :email, :password, 0)
    ');
    $stmt->execute([
        ':username' => $username,
        ':email'    => $email,
        ':password' => $passwordHash
    ]);

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Вы успешно зарегистрированы']);

} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка сервера при создании пользователя']);
}
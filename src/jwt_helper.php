<?php
declare(strict_types=1);

/**
 * Кодирует данные в Base64 URL-safe (без символов + и /, чтобы можно было вставить в URL)
 */
function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Декодирует Base64 URL-safe
 */
function base64UrlDecode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $padlen = 4 - $remainder;
        $data .= str_repeat('=', $padlen);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Создает JWT токен.
 * 
 * @param array $payload Данные (например, ['sub' => 1, 'role' => 'admin'])
 * @param string $secretKey Секретный ключ
 * @param int $ttl Время жизни токена в секундах
 */
function jwtEncode(array $payload, string $secretKey, int $ttl = 3600): string
{
    // 1. Формируем заголовок (Header)
    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    
    // 2. Добавляем время выдачи и истечения в Payload
    $payload['iat'] = time();
    $payload['exp'] = time() + $ttl;
    
    $payloadJson = json_encode($payload);
    
    // 3. Кодируем Header и Payload в Base64
    $base64Header = base64UrlEncode($header);
    $base64Payload = base64UrlEncode($payloadJson);
    
    // 4. Создаем подпись (Signature) с помощью секретного ключа
    $signature = hash_hmac('sha256', $base64Header . '.' . $base64Payload, $secretKey, true);
    $base64Signature = base64UrlEncode($signature);
    
    // 5. Собираем токен
    return $base64Header . '.' . $base64Payload . '.' . $base64Signature;
}

/**
 * Проверяет и декодирует JWT.
 * 
 * @return array|null Массив с данными или null, если токен невалидный/истек
 */
function jwtDecode(string $token, string $secretKey): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    
    [$base64Header, $base64Payload, $base64Signature] = $parts;
    
    // 1. Проверяем подпись (совпадает ли она с тем, что мы можем вычислить)
    $expectedSignature = base64UrlEncode(
        hash_hmac('sha256', $base64Header . '.' . $base64Payload, $secretKey, true)
    );
    
    // hash_equals защищает от timing-атак
    if (!hash_equals($expectedSignature, $base64Signature)) {
        return null; // Подпись неверная (токен подделан)
    }
    
    // 2. Декодируем Payload
    $payload = json_decode(base64UrlDecode($base64Payload), true);
    if (!is_array($payload)) {
        return null;
    }
    
    // 3. Проверяем время жизни
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return null; // Токен истек
    }
    
    return $payload;
}
<?php
declare(strict_types=1);

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Пропускаем комментарии
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Разделяем по первому знаку "="
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Убираем кавычки, если они есть
            $value = trim($value, '"\'');
            
            // Записываем в глобальные массивы
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Загружаем файл .env из корня проекта
loadEnv(__DIR__ . '/../.env');
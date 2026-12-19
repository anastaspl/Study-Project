<?php
declare(strict_types=1);

/**
 * Хелпер для безопасного вывода данных в HTML (защита от XSS)
 */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Форматирование цены (в копейках → «1 290»). 
 * Если price в БД хранится в рублях, уберите intdiv(..., 100) 
 * и оставьте просто number_format($price, 0, '.', ' ').
 */
function formatPrice(int $kopecks): string
{
    return number_format(intdiv($kopecks, 100), 0, '.', ' ');
}
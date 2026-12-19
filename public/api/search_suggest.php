<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$query = trim($_GET['q'] ?? '');

try {
    // Если поле пустое, показываем 5 популярных товаров
    if (mb_strlen($query) === 0) {
        $stmt = db()->query("SELECT DISTINCT name FROM goods_item WHERE quantity > 0 ORDER BY name ASC LIMIT 5");
        echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Экранируем спецсимволы (%, _, \)
    $escapedQuery = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
    $prefix = mb_substr($escapedQuery, 0, 4); 
    
    $sql = "
        SELECT DISTINCT name 
        FROM goods_item 
        WHERE quantity > 0 
          AND (
              name LIKE :exact ESCAPE '\\\\' 
              OR name LIKE :prefix ESCAPE '\\\\'
          )
        ORDER BY name ASC
        LIMIT 5
    ";
    
    $stmt = db()->prepare($sql);
    $stmt->bindValue(':exact', '%' . $escapedQuery . '%', PDO::PARAM_STR);
    $stmt->bindValue(':prefix', $prefix . '%', PDO::PARAM_STR);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($results, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
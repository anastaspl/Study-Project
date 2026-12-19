<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * @return array|null  null, если товара нет
 */
function findProductById(int $id): ?array
{
    $pdo = db();

    // 1. Сам товар
    $stmt = $pdo->prepare(
        'SELECT id, name, quantity, price
           FROM goods_item
          WHERE id = :id
          LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $goods = $stmt->fetch();

    if (!$goods) {
        return null;
    }

    // 2. Все фото товара
    $stmt = $pdo->prepare(
        'SELECT id, img
           FROM goods_photo
          WHERE goods_id = :id
          ORDER BY id'
    );
    $stmt->execute([':id' => $id]);
    $photoRows = $stmt->fetchAll();

    // 3. Главное фото
    $stmt = $pdo->prepare(
        'SELECT img_id
           FROM goods_main_img
          WHERE goods_id = :id
          LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $mainImgId = $stmt->fetchColumn(); // false, если нет
    $mainImgId = $mainImgId !== false ? (int)$mainImgId : null;

    // 4. Категории товара (по схеме их может быть >1)
    $stmt = $pdo->prepare(
        'SELECT c.id, c.name
           FROM categories_item ci
           JOIN categories c ON c.id = ci.category_id
          WHERE ci.goods_id = :id
          ORDER BY c.name'
    );
    $stmt->execute([':id' => $id]);
    $catRows = $stmt->fetchAll();

    // 5. Собираем контракт
    $photos = array_map(
        static fn(array $r): array => [
            'id'     => (int)$r['id'],
            'img'    => $r['img'],
            'isMain' => $mainImgId !== null && (int)$r['id'] === $mainImgId,
        ],
        $photoRows
    );

    $mainImage = null;
    foreach ($photos as $p) {
        if ($p['isMain']) { $mainImage = $p['img']; break; }
    }

    return [
        'id'        => (int)$goods['id'],
        'name'      => $goods['name'],
        'quantity'  => (int)$goods['quantity'],
        'price'     => (int)$goods['price'],
        'inStock'   => ((int)$goods['quantity']) > 0,
        'mainImage' => $mainImage,
        'photos'    => $photos,
        'category'  => $catRows[0]
            ? ['id' => (int)$catRows[0]['id'], 'name' => $catRows[0]['name']]
            : null,
        // 'categories' => array_map(...) — если понадобится всё many-to-many
    ];
}

/**
 * Получает название категории по её ID
 */
function findCategoryById(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, name FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $category = $stmt->fetch();
    
    return $category ?: null;
}

/**
 * Получает список товаров для конкретной категории.
 * Включает только ID, название, цену и ГЛАВНУЮ картинку.
 */
function findProductsByCategoryId(int $categoryId, ?int $limit = null): array
{
    $sql = "
        SELECT 
            g.id, 
            g.name, 
            g.price,
            p.img AS main_image
        FROM goods_item g
        INNER JOIN categories_item ci ON ci.goods_id = g.id
        INNER JOIN goods_main_img mi ON mi.goods_id = g.id
        INNER JOIN goods_photo p ON p.id = mi.img_id
        WHERE ci.category_id = :category_id
          AND g.quantity > 0
        GROUP BY g.id
        ORDER BY g.id DESC
    ";

    // Если передан лимит, добавляем его в запрос.
    // Принудительно приводим к (int), чтобы исключить любые SQL-инъекции.
    if ($limit !== null && $limit > 0) {
        $sql .= " LIMIT " . (int)$limit;
    }
    
    $stmt = db()->prepare($sql);
    $stmt->execute([':category_id' => $categoryId]);
    $rows = $stmt->fetchAll();

    // Приводим типы данных к нужному виду
    return array_map(static function(array $row): array {
        return [
            'id'         => (int)$row['id'],
            'name'       => $row['name'],
            'price'      => (int)$row['price'],
            'main_image' => $row['main_image']
        ];
    }, $rows);
}

/**
 * Получает список абсолютно всех категорий
 */
function getAllCategories(): array
{
    $stmt = db()->query('SELECT id, name FROM categories ORDER BY name ASC');
    return $stmt->fetchAll();
}

/**
 * Создает новый товар со всеми связями.
 * Возвращает ID созданного товара.
 * 
 * @throws Exception если что-то пошло не так
 */
function createProduct(array $data): int
{
    $pdo = db();
    $pdo->beginTransaction(); // Начинаем транзакцию

    try {
        // 1. Вставляем товар в goods_item
        $stmt = $pdo->prepare('
            INSERT INTO goods_item (name, quantity, price) 
            VALUES (:name, :quantity, :price)
        ');
        $stmt->execute([
            ':name'     => $data['name'],
            ':quantity' => $data['quantity'],
            ':price'    => $data['price'],
        ]);
        
        $goodsId = (int)$pdo->lastInsertId(); // Получаем ID только что созданного товара

        // 2. Вставляем картинки в goods_photo и запоминаем их ID
        $photoIds = []; // Массив для хранения ID вставленных фото
        if (!empty($data['photos'])) {
            $stmt = $pdo->prepare('INSERT INTO goods_photo (goods_id, img) VALUES (:goods_id, :img)');
            foreach ($data['photos'] as $imgPath) {
                $stmt->execute([
                    ':goods_id' => $goodsId,
                    ':img'      => $imgPath
                ]);
                $photoIds[] = (int)$pdo->lastInsertId();
            }
        }

        // 3. Назначаем главную картинку в goods_main_img
        if ($data['main_image_index'] !== null && isset($photoIds[$data['main_image_index']])) {
            $mainImgId = $photoIds[$data['main_image_index']];
            
            $stmt = $pdo->prepare('INSERT INTO goods_main_img (goods_id, img_id) VALUES (:goods_id, :img_id)');
            $stmt->execute([
                ':goods_id' => $goodsId,
                ':img_id'   => $mainImgId
            ]);
        }

        // 4. Привязываем к категории (categories_item)
        if (!empty($data['category_ids'])) {
            $stmt = $pdo->prepare('INSERT INTO categories_item (category_id, goods_id) VALUES (:category_id, :goods_id)');
            foreach ($data['category_ids'] as $catId) {
                $stmt->execute([
                    ':category_id' => $catId,
                    ':goods_id'    => $goodsId
                ]);
            }
        }

        $pdo->commit(); // Если всё ок — сохраняем изменения
        return $goodsId;

    } catch (Exception $e) {
        $pdo->rollBack(); // Если ошибка — отменяем всё
        throw $e;         // Пробрасываем ошибку дальше, чтобы API её поймало
    }
}

/**
 * Удаляет товар по ID вместе со всеми его связями вручную.
 * Заодно удаляет физические файлы картинок с диска.
 */
function deleteProduct(int $id): bool
{
    $pdo = db();
    
    // 1. Сначала получаем список всех картинок этого товара
    $stmt = $pdo->prepare('SELECT img FROM goods_photo WHERE goods_id = :id');
    $stmt->execute([':id' => $id]);
    $photos = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    
    try {
        // 2. Удаляем связи в БД
        $pdo->prepare('DELETE FROM categories_item WHERE goods_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM goods_main_img WHERE goods_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM goods_photo WHERE goods_id = :id')->execute([':id' => $id]);
        
        // 3. Удаляем сам товар
        $stmt = $pdo->prepare('DELETE FROM goods_item WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $deleted = $stmt->rowCount() > 0;

        // 4. Сохраняем изменения в БД
        $pdo->commit();

    } catch (Throwable $e) {
        // Если ошибка произошла ДО commit, откатываем транзакцию
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // 5. Удаляем файлы с диска (ВНЕ транзакции)
    if ($deleted && !empty($photos)) {
        // Определяем базовую директорию (папка public)
        // __DIR__ указывает на папку src, поднимаемся на уровень выше
        $baseDir = realpath(__DIR__ . '/../public');
        
        if ($baseDir) {
            foreach ($photos as $imgPath) {
                $fullPath = realpath($baseDir . '/' . ltrim($imgPath, '/'));
                
                // Проверяем, что файл существует и находится внутри папки public
                if ($fullPath && strpos($fullPath, $baseDir) === 0) {
                    if (is_file($fullPath)) {
                        // Подавляем ошибки функции unlink (@), чтобы скрипт не падал,
                        // если нет прав доступа к файлу
                        @unlink($fullPath); 
                    }
                }
            }
        }
    }

    return $deleted;
}

/**
 * Обновляет данные товара, полностью перезаписывая его картинки и категории.
 */
function updateProduct(int $id, array $data): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        // 1. Проверяем, существует ли такой товар
        $stmt = $pdo->prepare('SELECT id FROM goods_item WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) {
            return false; // Товара нет, возвращаем false
        }

        // 2. Обновляем основные данные товара
        $stmt = $pdo->prepare('
            UPDATE goods_item 
               SET name = :name, quantity = :quantity, price = :price 
             WHERE id = :id
        ');
        $stmt->execute([
            ':id'       => $id,
            ':name'     => $data['name'],
            ':quantity' => $data['quantity'],
            ':price'    => $data['price'],
        ]);

        // 3. Удаляем старые картинки и старые связи с категориями
        $pdo->prepare('DELETE FROM goods_main_img WHERE goods_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM goods_photo WHERE goods_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM categories_item WHERE goods_id = :id')->execute([':id' => $id]);

        // 4. Вставляем новые картинки
        $photoIds = [];
        if (!empty($data['photos'])) {
            $stmt = $pdo->prepare('INSERT INTO goods_photo (goods_id, img) VALUES (:goods_id, :img)');
            foreach ($data['photos'] as $imgPath) {
                $stmt->execute([':goods_id' => $id, ':img' => $imgPath]);
                $photoIds[] = (int)$pdo->lastInsertId();
            }
        }

        // 5. Назначаем новую главную картинку
        if ($data['main_image_index'] !== null && isset($photoIds[$data['main_image_index']])) {
            $mainImgId = $photoIds[$data['main_image_index']];
            $stmt = $pdo->prepare('INSERT INTO goods_main_img (goods_id, img_id) VALUES (:goods_id, :img_id)');
            $stmt->execute([':goods_id' => $id, ':img_id' => $mainImgId]);
        }

        // 6. Вставляем новые связи с категориями
        if (!empty($data['category_ids'])) {
            $stmt = $pdo->prepare('INSERT INTO categories_item (category_id, goods_id) VALUES (:category_id, :goods_id)');
            foreach ($data['category_ids'] as $catId) {
                $stmt->execute([':category_id' => $catId, ':goods_id' => $id]);
            }
        }

        $pdo->commit();
        return true;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Обновляет только количество товара в наличии.
 * 
 * @return bool true, если обновлено, false — если товара с таким ID нет
 */
function updateProductQuantity(int $id, int $quantity): bool
{
    $stmt = db()->prepare('UPDATE goods_item SET quantity = :quantity WHERE id = :id');
    $stmt->execute([
        ':quantity' => $quantity,
        ':id'       => $id,
    ]);
    
    // Если rowCount вернул 0, это может значить, что товара нет,
    // либо что новое количество совпадает со старым (MySQL не считает это изменением).
    // Поэтому для точности проверим существование записи.
    $check = db()->prepare('SELECT id FROM goods_item WHERE id = :id');
    $check->execute([':id' => $id]);
    
    return (bool)$check->fetch();
}

/**
 * Отменяет "зависшие" заказы (pending), которые были созданы более 10 минут назад.
 * Возвращает количество отмененных заказов.
 */
function cancelExpiredOrders(): int
{
    $pdo = db();
    
    // SQL-запрос: обновить статус на 'cancelled' там, 
    // где статус 'pending' и прошло больше 10 минут (INTERVAL 10 MINUTE)
    $sql = "
        UPDATE orders 
        SET status = 'cancelled' 
        WHERE status = 'pending' 
          AND created_at < (NOW() - INTERVAL 10 MINUTE)
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    // Возвращаем, сколько заказов мы только что отменили
    return $stmt->rowCount();
}

/**
 * Получает категории с постраничной навигацией
 */
function getCategoriesPaginated(int $limit, int $offset): array
{
    $sql = "SELECT id, name FROM categories ORDER BY id ASC LIMIT :limit OFFSET :offset";
    $stmt = db()->prepare($sql);
    
    // Для LIMIT и OFFSET в PDO MySQL нужно явно указывать тип int
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * Считает общее количество категорий (для пагинации)
 */
function getTotalCategoriesCount(): int
{
    $stmt = db()->query("SELECT COUNT(*) FROM categories");
    return (int)$stmt->fetchColumn();
}

/**
 * Поиск товаров с фильтрацией, сортировкой и пагинацией.
 * Возвращает массив ['items' => [...], 'total' => int]
 */
function searchProducts(string $query, string $sort, int $limit, int $offset, ?int $min_price = null, ?int $max_price = null, array $categories = []): array
{
    $pdo = db();
    
    $sql = "SELECT DISTINCT g.id, g.name, g.price, p.img AS main_image
            FROM goods_item g
            INNER JOIN goods_main_img mi ON mi.goods_id = g.id
            INNER JOIN goods_photo p ON p.id = mi.img_id
            WHERE g.quantity > 0";
    
    // Для категорий нужен JOIN, если они выбраны
    if (!empty($categories)) {
        $sql .= " AND g.id IN (SELECT goods_id FROM categories_item WHERE category_id IN (" . implode(',', array_map('intval', $categories)) . "))";
    }

    $params = [];

    if ($query !== '') {
        $escapedQuery = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $sql .= " AND g.name LIKE :query ESCAPE '\\\\'";
        $params[':query'] = '%' . $escapedQuery . '%';
    }

    if ($min_price !== null) {
        $sql .= " AND g.price >= :min_price";
        $params[':min_price'] = $min_price * 100;
    }
    if ($max_price !== null) {
        $sql .= " AND g.price <= :max_price";
        $params[':max_price'] = $max_price * 100;
    }

    $sql .= " ORDER BY g.id DESC LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll();

    // Подсчет для пагинации
    $countSql = "SELECT COUNT(DISTINCT g.id) FROM goods_item g INNER JOIN goods_main_img mi ON mi.goods_id = g.id WHERE g.quantity > 0";
    
    if (!empty($categories)) {
        $countSql .= " AND g.id IN (SELECT goods_id FROM categories_item WHERE category_id IN (" . implode(',', array_map('intval', $categories)) . "))";
    }
    if ($query !== '') $countSql .= " AND g.name LIKE :query ESCAPE '\\\\'";
    if ($min_price !== null) $countSql .= " AND g.price >= :min_price";
    if ($max_price !== null) $countSql .= " AND g.price <= :max_price";

    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    $items = array_map(static function(array $row): array {
        return [
            'id'         => (int)$row['id'],
            'name'       => $row['name'],
            'price'      => (int)$row['price'],
            'main_image' => $row['main_image']
        ];
    }, $items);

    return ['items' => $items, 'total' => $total];
}

/**
 * Получает историю оплаченных заказов пользователя.
 * Возвращает массив заказов, где у каждого заказа есть список товаров.
 */
/**
 * Получает историю оплаченных заказов пользователя.
 */
function getUserOrders(int $userId, ?int $limit = null, int $offset = 0): array
{
    $pdo = db();

    // 1. Получаем сами заказы (только оплаченные)
    $sql = "SELECT id, amount, address, created_at 
            FROM orders 
            WHERE user_id = :user_id AND status = 'paid'
            ORDER BY created_at DESC";
            
    if ($limit !== null) {
        $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    if ($limit !== null) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    $orders = $stmt->fetchAll();

    if (empty($orders)) {
        return [];
    }

    // 2. Для каждого заказа получаем список товаров
    $orderIds = array_column($orders, 'id');
    $inQuery = implode(',', array_fill(0, count($orderIds), '?'));

    $stmt = $pdo->prepare("
        SELECT 
            oi.order_id, 
            oi.quantity, 
            oi.price, 
            g.name AS goods_name,
            p.img AS main_image
        FROM order_items oi
        INNER JOIN goods_item g ON g.id = oi.goods_id
        LEFT JOIN goods_main_img mi ON mi.goods_id = g.id
        LEFT JOIN goods_photo p ON p.id = mi.img_id
        WHERE oi.order_id IN ($inQuery)
    ");
    $stmt->execute($orderIds);
    $items = $stmt->fetchAll();

    // 3. Группируем товары по ID заказа
    $itemsByOrder = [];
    foreach ($items as $item) {
        $itemsByOrder[$item['order_id']][] = [
            'name' => $item['goods_name'],
            'quantity' => (int)$item['quantity'],
            'price' => (int)$item['price'],
            'image' => $item['main_image']
        ];
    }

    // 4. Собираем финальный массив
    $result = [];
    foreach ($orders as $order) {
        $order['items'] = $itemsByOrder[$order['id']] ?? [];
        $result[] = $order;
    }

    return $result;
}

/**
 * Считает общее количество оплаченных заказов пользователя
 */
function getUserOrdersCount(int $userId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :user_id AND status = 'paid'");
    $stmt->execute([':user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}
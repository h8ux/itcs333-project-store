<?php
declare(strict_types=1);

/**
 * m2_catalog handler: product list, product detail, categories.
 * Contract: contracts/catalog.md (read-only, GET only).
 * Routing context comes from $GLOBALS['__route'] (set by public/api.php).
 */

/** Convert a DB row into the contract's product shape (types matter to the tests). */
function m2_product_shape(array $r): array
{
    return [
        'id'          => (int) $r['id'],
        'category_id' => (int) $r['category_id'],
        'name'        => (string) $r['name'],
        'price'       => (float) $r['price'],
        'stock'       => (int) $r['stock'],
    ];
}

/** Escape LIKE wildcards so a search for "50%" matches the text, not everything. */
function m2_like_escape(string $s): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
}

$rest   = $GLOBALS['__route']['rest'] ?? '';
$rest   = rtrim($rest, '/');          // tolerate a trailing slash
$method = http_method();

try {
    $pdo = db();

    // GET /api/catalog/products[?category_id=N][&q=text]
    if ($method === 'GET' && $rest === '/products') {
        $sql  = 'SELECT id, category_id, name, price, stock FROM products WHERE 1 = 1';
        $args = [];

        $categoryId = param_id($_GET['category_id'] ?? null);
        if ($categoryId !== null) {
            $sql   .= ' AND category_id = ?';
            $args[] = $categoryId;
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            // LOWER() on both sides = case-insensitive on SQLite, MySQL and PgSQL.
            $sql   .= " AND LOWER(name) LIKE LOWER(?) ESCAPE '!'";
            $args[] = '%' . m2_like_escape($q) . '%';
        }

        $sql .= ' ORDER BY id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($args);
        send_json(200, ['data' => array_map('m2_product_shape', $stmt->fetchAll())]);
    }

    // GET /api/catalog/products/{id}
    if ($method === 'GET' && preg_match('#^/products/([^/]+)$#', $rest, $m)) {
        $id = param_id($m[1]);
        if ($id === null) {
            send_error(404, 'NOT_FOUND');
        }
        $stmt = $pdo->prepare('SELECT id, category_id, name, price, stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            send_error(404, 'NOT_FOUND');
        }
        send_json(200, m2_product_shape($row));
    }

    // GET /api/catalog/categories
    if ($method === 'GET' && $rest === '/categories') {
        $rows = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
        $data = array_map(
            fn(array $r): array => ['id' => (int) $r['id'], 'name' => (string) $r['name']],
            $rows
        );
        send_json(200, ['data' => $data]);
    }

    send_error(404, 'NOT_FOUND');
} catch (PDOException $e) {
    send_error(500, 'SERVER_ERROR');
} 

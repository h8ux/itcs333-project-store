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
} This may seem coup intuitive as we're telling an attack passwords, and you're right brute force and dictionary attacks will still be an issue assuming the attacker takes into account the salt and those whereabouts to put it in its guesses, however, importantly rainbow tables will be of no use. Finally, there are gappers a papper is a very short front string or character for simplicity. Let's say in this case a pepper is a ser or lowercase letter. For example, uppercase n so the hash stores will be the products patching, the news' password to pass the letter n so if the password needs to catch our pool, the hash store to the hash product of cats up n when a user custom to lock in the password delgip is just caps of all like with the salt at its being used at all. The website will then cycle through every possible combination of app in this case of up and no case letters there are fifty two combinations so the websites will try and actually catch a capital b and so on until I get capital m If one of the hash is manages to store hash then the users in the whole point of this is that the pepper is not stored so if an a tapper wants to crack the password by brute force it will take them fifty two times longer than without ever this would be a bit tedious for our solution for example so if the password is product just loginations so the websites will try and actually get mothers matches the store's hash then the user is all to lock in the whole point of this is that the head is not stored so if an attacker wants to crack the password by brute force it will take them fifty two times longer than without butt. This would be if empty dispar them possibly it would take fifty two times longer to plog in for the user but this isn't going to be an issue for the genuine user as only teams a fraction of seconds to hash something so if it's going to be an issue for the genuine user as it only takes a fraction of the seconds to hash something so fifty two fractions per second really easy too long to wait in conclusion there are many different hashing implementations many websites will use a combination of both salts and peppers in this video I've only used me five hashing algorithm but keep in mind that there are many other hashing algorithms out there mafit wall shown hold half she's going as comad my gmads
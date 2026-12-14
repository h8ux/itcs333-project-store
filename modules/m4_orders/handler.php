<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = http_method();
$rest = trim($GLOBALS['__route']['rest'] ?? '', '/');

$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

if ($user_id <= 0) {
    send_error(401, 'AUTH_REQUIRED');
}

/*
 * POST /api/orders
 * Checkout
 */
if ($method === 'POST' && $rest === '') {
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT c.product_id, c.qty, p.price, p.stock
             FROM cart_items c
             JOIN products p ON p.id = c.product_id
             WHERE c.user_id = ?'
        );
        $stmt->execute([$user_id]);
        $cart = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$cart) {
            $pdo->rollBack();
            send_error(400, 'CART_EMPTY');
        }

        $total = 0.0;

        foreach ($cart as $item) {
            $qty = (int) $item['qty'];
            $stock = (int) $item['stock'];

            if ($stock < $qty) {
                $product_id = (int) $item['product_id'];
                $pdo->rollBack();
                send_error(409, 'INSUFFICIENT_STOCK', [
                    'product_id' => $product_id
                ]);
            }

            $total += $qty * (float) $item['price'];
        }

        $created_at = gmdate('Y-m-d\TH:i:s\Z');

        $order_id = db_insert_and_get_id($pdo, 'orders', [
            'user_id' => $user_id,
            'total' => $total,
            'created_at' => $created_at
        ]);

        $insert_item = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, qty, unit_price)
             VALUES (?, ?, ?, ?)'
        );

        $update_stock = $pdo->prepare(
            'UPDATE products
             SET stock = stock - ?
             WHERE id = ? AND stock >= ?'
        );

        $items = [];

        foreach ($cart as $item) {
            $product_id = (int) $item['product_id'];
            $qty = (int) $item['qty'];
            $unit_price = (float) $item['price'];

            $update_stock->execute([
                $qty,
                $product_id,
                $qty
            ]);

            if ($update_stock->rowCount() !== 1) {
                $pdo->rollBack();
                send_error(409, 'INSUFFICIENT_STOCK', [
                    'product_id' => $product_id
                ]);
            }

            $insert_item->execute([
                $order_id,
                $product_id,
                $qty,
                $unit_price
            ]);

            $items[] = [
                'product_id' => $product_id,
                'qty' => $qty,
                'unit_price' => $unit_price
            ];
        }

        $delete_cart = $pdo->prepare(
            'DELETE FROM cart_items WHERE user_id = ?'
        );
        $delete_cart->execute([$user_id]);

        $pdo->commit();

        send_json(201, [
            'id' => $order_id,
            'user_id' => $user_id,
            'total' => $total,
            'created_at' => $created_at,
            'items' => $items
        ]);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/*
 * GET /api/orders
 * Current user's order history
 */
if ($method === 'GET' && $rest === '') {
    $stmt = db()->prepare(
        'SELECT id, total, created_at
         FROM orders
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC'
    );

    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];

    foreach ($rows as $row) {
        $data[] = [
            'id' => (int) $row['id'],
            'total' => (float) $row['total'],
            'created_at' => $row['created_at']
        ];
    }

    send_json(200, ['data' => $data]);
}

/*
 * GET /api/orders/{id}
 * One order, owner or admin only
 */
if ($method === 'GET' && $rest !== '') {
    $order_id = param_id($rest);

    if ($order_id === null) {
        send_error(404, 'NOT_FOUND');
    }

    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT id, user_id, total, created_at
         FROM orders
         WHERE id = ?'
    );
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        send_error(404, 'NOT_FOUND');
    }

    $owner_id = (int) $order['user_id'];

    if ($owner_id !== $user_id) {
        $admin_stmt = $pdo->prepare(
            'SELECT is_admin FROM users WHERE id = ?'
        );
        $admin_stmt->execute([$user_id]);
        $is_admin = (int) $admin_stmt->fetchColumn();

        if ($is_admin !== 1) {
            send_error(403, 'FORBIDDEN');
        }
    }

    $items_stmt = $pdo->prepare(
        'SELECT product_id, qty, unit_price
         FROM order_items
         WHERE order_id = ?
         ORDER BY id'
    );
    $items_stmt->execute([$order_id]);

    $rows = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    $items = [];

    foreach ($rows as $row) {
        $items[] = [
            'product_id' => (int) $row['product_id'],
            'qty' => (int) $row['qty'],
            'unit_price' => (float) $row['unit_price']
        ];
    }

    send_json(200, [
        'id' => (int) $order['id'],
        'user_id' => $owner_id,
        'total' => (float) $order['total'],
        'created_at' => $order['created_at'],
        'items' => $items
    ]);
}

send_error(404, 'NOT_FOUND');

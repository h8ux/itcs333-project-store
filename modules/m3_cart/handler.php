<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$rest = trim($GLOBALS['__route']['rest'] ?? '', '/');

// 1. التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'AUTH_REQUIRED']);
    exit;
}
$user_id = $_SESSION['user_id'];

$input = json_decode(file_get_contents('php://input'), true) ?? [];

// ==========================================
// GET: جلب السلة
// ==========================================
if ($method === 'GET' && $rest === '') {
    $stmt = db()->prepare("
        SELECT c.id, c.product_id, c.qty, p.price as unit_price
        FROM cart_items c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    $total = 0;
    foreach ($rows as $row) {
        $subtotal = (float)$row['qty'] * (float)$row['unit_price'];
        $total += $subtotal;
        $data[] = [
            'id' => (int)$row['id'],
            'product_id' => (int)$row['product_id'],
            'qty' => (int)$row['qty'],
            'unit_price' => (float)$row['unit_price'],
            'subtotal' => $subtotal
        ];
    }
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['data' => $data, 'total' => $total]);
    exit;
}

// ==========================================
// POST: إضافة منتج للسلة
// ==========================================
if ($method === 'POST' && $rest === '') {
    $product_id = $input['product_id'] ?? null;
    $qty = $input['qty'] ?? null;

    // 1. التحقق من صحة الكمية (422)
    if (!$product_id || $qty === null || $qty < 1) {
        http_response_code(422);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'VALIDATION', 'fields' => ['qty' => 'must be >= 1']]);
        exit;
    }

    // 2. التأكد أن المنتج موجود (404)
    $stmt = db()->prepare("SELECT price FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'PRODUCT_NOT_FOUND']);
        exit;
    }
    $unit_price = (float)$product['price'];

    // 3. هل المنتج موجود أصلاً في السلة؟
    $stmt = db()->prepare("SELECT id, qty FROM cart_items WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // تحديث الكمية
        $final_qty = (int)$existing['qty'] + (int)$qty;
        $stmt = db()->prepare("UPDATE cart_items SET qty = ? WHERE id = ?");
        $stmt->execute([$final_qty, $existing['id']]);
        $item_id = (int)$existing['id'];
    } else {
        // إضافة جديد (باستخدام الدالة بالشكل الصحيح اللي يطلبه الدكتور)
        $item_id = db_insert_and_get_id(
            db(), 
            'cart_items', 
            [
                'user_id' => $user_id,
                'product_id' => $product_id,
                'qty' => $qty
            ]
        );
        $final_qty = (int)$qty;
    }

    // 4. إرجاع 201 (تم الإنشاء)
    http_response_code(201);
    header('Content-Type: application/json');
    echo json_encode([
        'id' => $item_id,
        'product_id' => (int)$product_id,
        'qty' => $final_qty,
        'unit_price' => $unit_price,
        'subtotal' => (float)($final_qty * $unit_price)
    ]);
    exit;
}

// ==========================================
// PATCH & DELETE:
// ==========================================
if (is_numeric($rest)) {
    $cart_id = (int)$rest;

    // التأكد أن السطر موجود ويخص المستخدم الحالي
    $stmt = db()->prepare("SELECT c.product_id, p.price as unit_price FROM cart_items c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'NOT_FOUND']);
        exit;
    }

    //(PATCH)
    if ($method === 'PATCH') {
        $qty = $input['qty'] ?? null;
        if ($qty === null || $qty < 1) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'VALIDATION', 'fields' => ['qty' => 'must be >= 1']]);
            exit;
        }

        $stmt = db()->prepare("UPDATE cart_items SET qty = ? WHERE id = ?");
        $stmt->execute([$qty, $cart_id]);

        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode([
            'id' => $cart_id,
            'product_id' => (int)$item['product_id'],
            'qty' => (int)$qty,
            'unit_price' => (float)$item['unit_price'],
            'subtotal' => (float)((int)$qty * (float)$item['unit_price'])
        ]);
        exit;
    }

    //  (DELETE)
    if ($method === 'DELETE') {
        $stmt = db()->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $user_id]);

        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(['deleted' => true]);
        exit;
    }
}

// 404 لأي مسار ثاني
http_response_code(404);
header('Content-Type: application/json');
echo json_encode(['error' => 'NOT_FOUND']);
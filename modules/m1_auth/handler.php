<?php
declare(strict_types=1);

/**
 * ITCS333 Project — m1_auth handler.
 * Implements /api/auth/register, /api/auth/login, /api/auth/logout, and /api/auth/me.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = strtoupper(http_method());
$rest = trim((string)($GLOBALS['__route']['rest'] ?? ''), '/');
$input = json_body();

function m1_auth_db(): PDO
{
    if (!function_exists('db')) {
        send_error(503, 'MODULE_UNAVAILABLE', ['module' => 'm1_auth']);
    }

    $pdo = db();
    if (!($pdo instanceof PDO)) {
        send_error(503, 'MODULE_UNAVAILABLE', ['module' => 'm1_auth']);
    }

    return $pdo;
}

// 1. POST /api/auth/register
if ($method === 'POST' && $rest === 'register') {
    $username = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $isAdmin = array_key_exists('is_admin', $input) ? (int)$input['is_admin'] : 0;

    $fields = [];
    if ($username === '') {
        $fields['username'] = 'required';
    }
    if ($password === '') {
        $fields['password'] = 'required';
    }
    if (!empty($fields)) {
        send_error(422, 'VALIDATION', ['fields' => $fields]);
    }

    $pdo = m1_auth_db();

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
    $checkStmt->execute([':username' => $username]);
    if ($checkStmt->fetch()) {
        send_error(409, 'USERNAME_TAKEN');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if (function_exists('db_insert_and_get_id')) {
        $newId = db_insert_and_get_id($pdo, 'users', [
            'username' => $username,
            'password_hash' => $passwordHash,
            'is_admin' => $isAdmin,
        ]);
    } else {
        $insertStmt = $pdo->prepare( 'INSERT INTO users (username, password_hash, is_admin) VALUES (:username, :password_hash, :is_admin)');
        $insertStmt->execute([
            ':username' => $username,
            ':password_hash' => $passwordHash,
            ':is_admin' => $isAdmin,
        ]);
        $newId = (int)$pdo->lastInsertId();
    }

    send_json(201, [
        'id' => $newId,
        'username' => $username,
        'is_admin' => $isAdmin,
    ]);
}

// 2. POST /api/auth/login
if ($method === 'POST' && $rest === 'login') {
    $username = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($username === '' || $password === '') {
        send_error(401, 'INVALID_CREDENTIALS');
    }

    $pdo = m1_auth_db();

    $stmt = $pdo->prepare('SELECT id, username, password_hash, is_admin FROM users WHERE username = :username');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        send_error(401, 'INVALID_CREDENTIALS');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['is_admin'] = (int)$user['is_admin'];

    $token = bin2hex(random_bytes(16));
    $_SESSION['csrf_token'] = $token;

    send_json(200, [
        'id' => (int)$user['id'],
        'username' => (string)$user['username'],
        'is_admin' => (int)$user['is_admin'],
        'token' => $token,
    ]);
}

// 3. POST /api/auth/logout
if ($method === 'POST' && $rest === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();

    send_json(200, ['ok' => true]);
}

// 4. GET /api/auth/me
if ($method === 'GET' && $rest === 'me') {
    if (!isset($_SESSION['user_id'])) {
        send_error(401, 'AUTH_REQUIRED');
    }

    send_json(200, [
        'id' => (int)$_SESSION['user_id'],
        'username' => (string)($_SESSION['username'] ?? ''),
        'is_admin' => (int)($_SESSION['is_admin'] ?? 0),
    ]);
}

send_error(404, 'NOT_FOUND', ['module' => 'm1_auth', 'rest' => $rest]);
<?php
// Authentication API Endpoint

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/utils.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Register new user
if ($method === 'POST' && $action === 'register') {
    $data = getJSONInput();

    $missing = validateRequired($data, ['username', 'email', 'password']);
    if (!empty($missing)) {
        sendJSON(['error' => 'Missing required fields: ' . implode(', ', $missing)], 400);
    }

    if (!validateEmail($data['email'])) {
        sendJSON(['error' => 'Invalid email address'], 400);
    }

    if (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
        sendJSON(['error' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'], 400);
    }

    $db = getDB();

    // Check if username or email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$data['username'], $data['email']]);
    if ($stmt->fetch()) {
        sendJSON(['error' => 'Username or email already exists'], 409);
    }

    // Create user
    $passwordHash = hashPassword($data['password']);
    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
    $stmt->execute([$data['username'], $data['email'], $passwordHash]);

    $userId = $db->lastInsertId();
    $sessionId = createSession($userId);

    sendJSON([
        'success' => true,
        'session_id' => $sessionId,
        'user' => [
            'id' => $userId,
            'username' => $data['username'],
            'email' => $data['email']
        ]
    ], 201);
}

// Login
if ($method === 'POST' && $action === 'login') {
    $data = getJSONInput();

    $missing = validateRequired($data, ['username', 'password']);
    if (!empty($missing)) {
        sendJSON(['error' => 'Missing required fields: ' . implode(', ', $missing)], 400);
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, password_hash FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$data['username'], $data['username']]);
    $user = $stmt->fetch();

    if (!$user || !verifyPassword($data['password'], $user['password_hash'])) {
        sendJSON(['error' => 'Invalid credentials'], 401);
    }

    $sessionId = createSession($user['id']);

    sendJSON([
        'success' => true,
        'session_id' => $sessionId,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email']
        ]
    ]);
}

// Logout
if ($method === 'POST' && $action === 'logout') {
    $sessionId = getSessionFromRequest();
    if ($sessionId) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
    }

    sendJSON(['success' => true]);
}

// Get current user
if ($method === 'GET' && $action === 'me') {
    $user = requireAuth();
    sendJSON([
        'user' => [
            'id' => $user['user_id'],
            'username' => $user['username'],
            'email' => $user['email']
        ]
    ]);
}

sendJSON(['error' => 'Invalid request'], 400);

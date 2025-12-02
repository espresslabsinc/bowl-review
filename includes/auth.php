<?php
// Authentication Helper Functions

require_once __DIR__ . '/db.php';

function generateSessionId() {
    return bin2hex(random_bytes(32));
}

function createSession($userId) {
    $db = getDB();
    $sessionId = generateSessionId();
    $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

    $stmt = $db->prepare("INSERT INTO sessions (id, user_id, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$sessionId, $userId, $expiresAt]);

    return $sessionId;
}

function validateSession($sessionId) {
    if (!$sessionId) {
        return null;
    }

    $db = getDB();
    $stmt = $db->prepare("
        SELECT s.user_id, u.username, u.email
        FROM sessions s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$sessionId]);
    $session = $stmt->fetch();

    return $session ?: null;
}

function getSessionFromRequest() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        return $matches[1];
    }

    return $_COOKIE['session_id'] ?? null;
}

function requireAuth() {
    $sessionId = getSessionFromRequest();
    $user = validateSession($sessionId);

    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    return $user;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function cleanupExpiredSessions() {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM sessions WHERE expires_at < NOW()");
    $stmt->execute();
}

<?php
// Places API Endpoint

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/utils.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

// Get all places or search nearby
if ($method === 'GET') {
    $lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
    $lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;
    $radius = isset($_GET['radius']) ? floatval($_GET['radius']) : 10; // km
    $placeId = isset($_GET['id']) ? intval($_GET['id']) : null;

    // Get single place
    if ($placeId) {
        $stmt = $db->prepare("
            SELECT p.*, u.username as created_by_username
            FROM places p
            JOIN users u ON p.created_by = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$placeId]);
        $place = $stmt->fetch();

        if (!$place) {
            sendJSON(['error' => 'Place not found'], 404);
        }

        sendJSON(['place' => $place]);
    }

    // Get all or nearby places
    if ($lat !== null && $lng !== null) {
        // Get places within radius
        $stmt = $db->prepare("
            SELECT p.*, u.username as created_by_username,
                   (6371 * acos(cos(radians(?)) * cos(radians(latitude)) *
                   cos(radians(longitude) - radians(?)) + sin(radians(?)) *
                   sin(radians(latitude)))) AS distance
            FROM places p
            JOIN users u ON p.created_by = u.id
            HAVING distance < ?
            ORDER BY distance
        ");
        $stmt->execute([$lat, $lng, $lat, $radius]);
    } else {
        // Get all places
        $stmt = $db->prepare("
            SELECT p.*, u.username as created_by_username
            FROM places p
            JOIN users u ON p.created_by = u.id
            ORDER BY p.created_at DESC
            LIMIT 100
        ");
        $stmt->execute();
    }

    $places = $stmt->fetchAll();
    sendJSON(['places' => $places]);
}

// Create new place
if ($method === 'POST') {
    $user = requireAuth();
    $data = getJSONInput();

    $missing = validateRequired($data, ['name', 'address', 'latitude', 'longitude']);
    if (!empty($missing)) {
        sendJSON(['error' => 'Missing required fields: ' . implode(', ', $missing)], 400);
    }

    $stmt = $db->prepare("
        INSERT INTO places (name, address, latitude, longitude, description, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['name'],
        $data['address'],
        $data['latitude'],
        $data['longitude'],
        $data['description'] ?? null,
        $user['user_id']
    ]);

    $placeId = $db->lastInsertId();

    $stmt = $db->prepare("SELECT * FROM places WHERE id = ?");
    $stmt->execute([$placeId]);
    $place = $stmt->fetch();

    sendJSON(['success' => true, 'place' => $place], 201);
}

// Update place
if ($method === 'PUT') {
    $user = requireAuth();
    $data = getJSONInput();

    if (!isset($data['id'])) {
        sendJSON(['error' => 'Place ID required'], 400);
    }

    // Verify ownership
    $stmt = $db->prepare("SELECT created_by FROM places WHERE id = ?");
    $stmt->execute([$data['id']]);
    $place = $stmt->fetch();

    if (!$place) {
        sendJSON(['error' => 'Place not found'], 404);
    }

    if ($place['created_by'] != $user['user_id']) {
        sendJSON(['error' => 'You can only edit your own places'], 403);
    }

    $updates = [];
    $params = [];

    if (isset($data['name'])) {
        $updates[] = "name = ?";
        $params[] = $data['name'];
    }
    if (isset($data['address'])) {
        $updates[] = "address = ?";
        $params[] = $data['address'];
    }
    if (isset($data['description'])) {
        $updates[] = "description = ?";
        $params[] = $data['description'];
    }

    if (empty($updates)) {
        sendJSON(['error' => 'No fields to update'], 400);
    }

    $params[] = $data['id'];
    $sql = "UPDATE places SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    $stmt = $db->prepare("SELECT * FROM places WHERE id = ?");
    $stmt->execute([$data['id']]);
    $updatedPlace = $stmt->fetch();

    sendJSON(['success' => true, 'place' => $updatedPlace]);
}

// Delete place
if ($method === 'DELETE') {
    $user = requireAuth();
    $placeId = isset($_GET['id']) ? intval($_GET['id']) : null;

    if (!$placeId) {
        sendJSON(['error' => 'Place ID required'], 400);
    }

    // Verify ownership
    $stmt = $db->prepare("SELECT created_by FROM places WHERE id = ?");
    $stmt->execute([$placeId]);
    $place = $stmt->fetch();

    if (!$place) {
        sendJSON(['error' => 'Place not found'], 404);
    }

    if ($place['created_by'] != $user['user_id']) {
        sendJSON(['error' => 'You can only delete your own places'], 403);
    }

    $stmt = $db->prepare("DELETE FROM places WHERE id = ?");
    $stmt->execute([$placeId]);

    sendJSON(['success' => true]);
}

sendJSON(['error' => 'Invalid request'], 400);

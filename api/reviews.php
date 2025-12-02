<?php
// Reviews API Endpoint

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/utils.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

// Get reviews for a place
if ($method === 'GET') {
    $placeId = isset($_GET['place_id']) ? intval($_GET['place_id']) : null;

    if (!$placeId) {
        sendJSON(['error' => 'Place ID required'], 400);
    }

    $stmt = $db->prepare("
        SELECT r.*, u.username
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.place_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$placeId]);
    $reviews = $stmt->fetchAll();

    sendJSON(['reviews' => $reviews]);
}

// Create review
if ($method === 'POST') {
    $user = requireAuth();
    $data = getJSONInput();

    $missing = validateRequired($data, ['place_id', 'rating']);
    if (!empty($missing)) {
        sendJSON(['error' => 'Missing required fields: ' . implode(', ', $missing)], 400);
    }

    $rating = intval($data['rating']);
    if ($rating < 1 || $rating > 5) {
        sendJSON(['error' => 'Rating must be between 1 and 5'], 400);
    }

    // Check if place exists
    $stmt = $db->prepare("SELECT id FROM places WHERE id = ?");
    $stmt->execute([$data['place_id']]);
    if (!$stmt->fetch()) {
        sendJSON(['error' => 'Place not found'], 404);
    }

    // Check if user already reviewed this place
    $stmt = $db->prepare("SELECT id FROM reviews WHERE user_id = ? AND place_id = ?");
    $stmt->execute([$user['user_id'], $data['place_id']]);
    if ($stmt->fetch()) {
        sendJSON(['error' => 'You have already reviewed this place'], 409);
    }

    $cleanlinessRating = isset($data['cleanliness_rating']) ? intval($data['cleanliness_rating']) : null;
    $accessibilityRating = isset($data['accessibility_rating']) ? intval($data['accessibility_rating']) : null;

    $stmt = $db->prepare("
        INSERT INTO reviews (place_id, user_id, rating, comment, cleanliness_rating, accessibility_rating)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['place_id'],
        $user['user_id'],
        $rating,
        $data['comment'] ?? null,
        $cleanlinessRating,
        $accessibilityRating
    ]);

    $reviewId = $db->lastInsertId();

    // Update place rating
    updatePlaceRating($data['place_id']);

    $stmt = $db->prepare("
        SELECT r.*, u.username
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reviewId]);
    $review = $stmt->fetch();

    sendJSON(['success' => true, 'review' => $review], 201);
}

// Update review
if ($method === 'PUT') {
    $user = requireAuth();
    $data = getJSONInput();

    if (!isset($data['id'])) {
        sendJSON(['error' => 'Review ID required'], 400);
    }

    // Verify ownership
    $stmt = $db->prepare("SELECT user_id, place_id FROM reviews WHERE id = ?");
    $stmt->execute([$data['id']]);
    $review = $stmt->fetch();

    if (!$review) {
        sendJSON(['error' => 'Review not found'], 404);
    }

    if ($review['user_id'] != $user['user_id']) {
        sendJSON(['error' => 'You can only edit your own reviews'], 403);
    }

    $updates = [];
    $params = [];

    if (isset($data['rating'])) {
        $rating = intval($data['rating']);
        if ($rating < 1 || $rating > 5) {
            sendJSON(['error' => 'Rating must be between 1 and 5'], 400);
        }
        $updates[] = "rating = ?";
        $params[] = $rating;
    }

    if (isset($data['comment'])) {
        $updates[] = "comment = ?";
        $params[] = $data['comment'];
    }

    if (isset($data['cleanliness_rating'])) {
        $updates[] = "cleanliness_rating = ?";
        $params[] = intval($data['cleanliness_rating']);
    }

    if (isset($data['accessibility_rating'])) {
        $updates[] = "accessibility_rating = ?";
        $params[] = intval($data['accessibility_rating']);
    }

    if (empty($updates)) {
        sendJSON(['error' => 'No fields to update'], 400);
    }

    $params[] = $data['id'];
    $sql = "UPDATE reviews SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    // Update place rating
    updatePlaceRating($review['place_id']);

    $stmt = $db->prepare("
        SELECT r.*, u.username
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$data['id']]);
    $updatedReview = $stmt->fetch();

    sendJSON(['success' => true, 'review' => $updatedReview]);
}

// Delete review
if ($method === 'DELETE') {
    $user = requireAuth();
    $reviewId = isset($_GET['id']) ? intval($_GET['id']) : null;

    if (!$reviewId) {
        sendJSON(['error' => 'Review ID required'], 400);
    }

    // Verify ownership
    $stmt = $db->prepare("SELECT user_id, place_id FROM reviews WHERE id = ?");
    $stmt->execute([$reviewId]);
    $review = $stmt->fetch();

    if (!$review) {
        sendJSON(['error' => 'Review not found'], 404);
    }

    if ($review['user_id'] != $user['user_id']) {
        sendJSON(['error' => 'You can only delete your own reviews'], 403);
    }

    $placeId = $review['place_id'];

    $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$reviewId]);

    // Update place rating
    updatePlaceRating($placeId);

    sendJSON(['success' => true]);
}

sendJSON(['error' => 'Invalid request'], 400);

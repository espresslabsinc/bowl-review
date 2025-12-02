<?php
// Utility Functions

function sendJSON($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}

function getJSONInput() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateRequired($data, $fields) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    return $missing;
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // km

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earthRadius * $c;

    return $distance;
}

function updatePlaceRating($placeId) {
    $db = getDB();

    $stmt = $db->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as count
        FROM reviews
        WHERE place_id = ?
    ");
    $stmt->execute([$placeId]);
    $result = $stmt->fetch();

    $stmt = $db->prepare("
        UPDATE places
        SET average_rating = ?, review_count = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $result['avg_rating'] ?? 0,
        $result['count'] ?? 0,
        $placeId
    ]);
}

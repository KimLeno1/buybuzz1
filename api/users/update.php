<?php
// /api/users/update.php
session_start();
require_once '../config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();
$userId = $userData['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data)) {
    jsonResponse(['error' => 'No data provided'], 400);
}

// Only allow updating specific fields
$allowedFields = ['name', 'phone'];
$updates = [];
$params = [];

foreach ($data as $key => $value) {
    if (in_array($key, $allowedFields)) {
        $updates[] = "$key = ?";
        $params[] = $value;
    }
}

if (empty($updates)) {
    jsonResponse(['error' => 'No valid fields to update'], 400);
}

$params[] = $userId;
$sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['message' => 'Profile updated successfully']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Update failed'], 500);
}
?>

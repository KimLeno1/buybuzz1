<?php
// /api/services/update.php
session_start();
require_once '../config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();
if (empty($userData['is_admin'])) {
    jsonResponse(['error' => 'Admin access required'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['id'])) {
    jsonResponse(['error' => 'Missing service ID'], 400);
}

$id = $data['id'];
unset($data['id']);

$updates = [];
$params = [];

foreach ($data as $key => $value) {
    $updates[] = "$key = ?";
    $params[] = $value;
}

if (empty($updates)) {
    jsonResponse(['error' => 'No data to update'], 400);
}

$params[] = $id;
$sql = "UPDATE bundles SET " . implode(', ', $updates) . " WHERE id = ?";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['message' => 'Service updated successfully']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Update failed'], 500);
}
?>

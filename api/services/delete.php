<?php
// /api/services/delete.php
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

try {
    $stmt = $pdo->prepare("DELETE FROM bundles WHERE id = ?");
    $stmt->execute([$data['id']]);
    jsonResponse(['message' => 'Service deleted successfully']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Delete failed'], 500);
}
?>

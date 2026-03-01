<?php
// /api/orders/update-status.php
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

if (empty($data['order_id']) || empty($data['status'])) {
    jsonResponse(['error' => 'Missing order ID or status'], 400);
}

try {
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$data['status'], $data['order_id']]);
    jsonResponse(['message' => 'Order status updated successfully']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Update failed'], 500);
}
?>

<?php
// /api/orders/list.php
session_start();
require_once '../config.php';
require_once '../cors.php';

$userData = verifyToken();
$userId = $userData['user_id'];

try {
    if (!empty($userData['is_admin']) && isset($_GET['all'])) {
        $stmt = $pdo->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
    }
    $orders = $stmt->fetchAll();
    jsonResponse($orders);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to fetch orders'], 500);
}
?>

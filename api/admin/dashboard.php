<?php
// /api/admin/dashboard.php
require_once '../config.php';
require_once '../cors.php';

$userData = verifyToken();
if (empty($userData['is_admin'])) {
    jsonResponse(['error' => 'Admin access required'], 403);
}

try {
    $stats = [
        'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'total_orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'total_revenue' => $pdo->query("SELECT SUM(amount) FROM orders WHERE status = 'Completed'")->fetchColumn() ?? 0,
        'pending_orders' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
        'recent_orders' => $pdo->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll()
    ];
    jsonResponse($stats);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to fetch dashboard stats'], 500);
}
?>

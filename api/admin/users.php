<?php
// /api/admin/users.php
session_start();
require_once '../config.php';
require_once '../cors.php';

$userData = verifyToken();
if (empty($userData['is_admin'])) {
    jsonResponse(['error' => 'Admin access required'], 403);
}

try {
    $stmt = $pdo->query("SELECT id, name, email, phone, rank, xp, balance, is_admin, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
    jsonResponse($users);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to fetch users'], 500);
}
?>

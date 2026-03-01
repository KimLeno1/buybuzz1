<?php
// /api/users/profile.php
session_start();
require_once '../config.php';
require_once '../cors.php';

$userData = verifyToken();
$userId = $userData['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, rank, xp, balance, is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user) {
        jsonResponse(['user' => $user]);
    } else {
        jsonResponse(['error' => 'User not found'], 404);
    }
} catch (PDOException $e) {
    jsonResponse(['error' => 'Database error'], 500);
}
?>

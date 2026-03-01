<?php
// /api/services/list.php
session_start();
require_once '../config.php';
require_once '../cors.php';

$category = $_GET['category'] ?? null;
$action = $_GET['action'] ?? null;

try {
    if ($action === 'checkers') {
        $userData = verifyToken();
        $stmt = $pdo->prepare("SELECT * FROM checkers WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userData['user_id']]);
        $data = $stmt->fetchAll();
    } elseif ($action === 'flyers') {
        $userData = verifyToken();
        $stmt = $pdo->prepare("SELECT * FROM flyer_orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userData['user_id']]);
        $data = $stmt->fetchAll();
    } elseif ($category && $category !== 'All') {
        $stmt = $pdo->prepare("SELECT * FROM bundles WHERE category = ?");
        $stmt->execute([$category]);
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT * FROM bundles");
        $data = $stmt->fetchAll();
    }
    jsonResponse($data);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to fetch services: ' . $e->getMessage()], 500);
}
?>

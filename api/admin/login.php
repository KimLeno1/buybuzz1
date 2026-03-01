<?php
// /api/admin/login.php
session_start();
require_once '../config.php';
require_once '../cors.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['email']) || empty($data['password'])) {
    jsonResponse(['error' => 'Missing credentials'], 400);
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_admin = 1");
    $stmt->execute([$data['email']]);
    $user = $stmt->fetch();

    if ($user && password_verify($data['password'], $user['password'])) {
        $payload = base64_encode(json_encode(['user_id' => $user['id'], 'email' => $user['email'], 'is_admin' => true]));
        $token = "header.$payload.signature";

        jsonResponse([
            'message' => 'Admin login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'isAdmin' => true
            ]
        ]);
    } else {
        jsonResponse(['error' => 'Invalid admin credentials'], 401);
    }
} catch (PDOException $e) {
    jsonResponse(['error' => 'Login failed'], 500);
}
?>

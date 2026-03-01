<?php
// /api/auth/register.php
require_once '../config.php';
require_once '../cors.php';
global $pdo; // Or global $conn; depending on your config.php name


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
    jsonResponse(['error' => 'Please fill in all required fields: Name, Email, and Password.'], 400);
}

$name = strip_tags($data['name']);
$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$phone = preg_replace('/[^0-9]/', '', $data['phone'] ?? '');
$passwordRaw = $data['password'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'The email address provided is not valid.'], 400);
}

if (strlen($passwordRaw) < 8) {
    jsonResponse(['error' => 'Password must be at least 8 characters long.'], 400);
}

$password = password_hash($passwordRaw, PASSWORD_BCRYPT);

try {
        // 1. Ensure $pdo is available from your included config file
    global $pdo;

    if (!$pdo) {
        // This prevents the "prepare() on null" Fatal Error
        throw new Exception("Database connection not established. Check your config file.");
    }
    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $password]);
    
    $userId = $pdo->lastInsertId();
    
    // Generate simple token
    $payload = base64_encode(json_encode(['user_id' => $userId, 'email' => $email, 'is_admin' => false]));
    $token = "header.$payload.signature";

    jsonResponse([
        'message' => 'User registered successfully',
        'token' => $token,
        'user' => [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'rank' => 'Seeker',
            'balance' => 0
        ]
    ]);
} catch (Exception $e) {
    // Catch BOTH PDOExceptions and general Exceptions
    if (isset($e->errorInfo) && $e->errorInfo[1] == 1062) {
        jsonResponse(['error' => 'Email or phone already exists'], 409);
    }
    jsonResponse(['error' => 'Registration failed: ' . $e->getMessage()], 500);
}
?>

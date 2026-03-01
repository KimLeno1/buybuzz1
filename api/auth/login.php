<?php
   ob_clean(); // Clears any accidental whitespace or error text
header('Content-Type: application/json');
// /api/auth/login.php
require_once '../config.php';
require_once '../cors.php';
global $pdo; // Or global $conn; depending on your config.php name


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['email']) || empty($data['password'])) {
    jsonResponse(['error' => 'Please provide both email and password to sign in.'], 400);
}

$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$password = $data['password'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'The email address provided is not valid.'], 400);
}

try {
    // 1. Establish Connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Fetch User (Add this query back in!)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 3. Verify Password
    if ($user && password_verify($password, $user['password'])) {
        $payload = base64_encode(json_encode(['user_id' => $user['id'], 'email' => $user['email'], 'is_admin' => $user['is_admin']]));
        $token = "header.$payload.signature";

        jsonResponse([
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'rank' => $user['rank'],
                'balance' => (float)$user['balance'],
                'isAdmin' => (bool)$user['is_admin']
            ]
        ]);
    } else {
        jsonResponse(['error' => 'Invalid email or password'], 401);
    }

} catch (PDOException $e) {
    // Return error as valid JSON so the frontend doesn't crash
    header('Content-Type: application/json');
    die(json_encode(["error" => "Database error: " . $e->getMessage()]));
}

?>

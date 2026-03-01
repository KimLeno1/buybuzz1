<?php

// Polyfill for getallheaders() if it doesn't exist on this server
if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }
}

// /api/config.php

// Database configuration
define('DB_HOST', 'sql105.infinityfree.com');
define('DB_NAME', 'if0_40089016_encarto');
define('DB_USER', 'if0_40089016');
define('DB_PASS', 'qJnjYs1xNYEybxQ');


// JWT Secret Key
define('JWT_SECRET', 'your_super_secret_key_here');

// Paystack Configuration
define('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxx');

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    // Set error mode to exception so your try/catch actually works
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Fetch as associative array by default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(["error" => "Database connection failed: " . $e->getMessage()]);
    exit;
}
// Helper function for JSON response
function jsonResponse($data, $status = 200) {
    header('Content-Type: application/json');
    http_response_code($status);
    echo JSON_encode($data);
    exit;
}

// Simple JWT-like token verification
function verifyToken() {
    $headers = getallheaders();
    $authHeader = null;
    
    // Case-insensitive header check
    foreach ($headers as $name => $value) {
        if (strtolower($name) === 'authorization') {
            $authHeader = $value;
            break;
        }
    }

    if (!$authHeader) {
        jsonResponse(['error' => 'Authentication required. Please log in to continue.'], 401);
    }

    $token = str_replace('Bearer ', '', $authHeader);
    $parts = explode('.', $token);

    if (count($parts) !== 3) {
        jsonResponse(['error' => 'Invalid session format. Please log in again.'], 401);
    }

    try {
        $payload = $parts[1];
        $decoded = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $payload)), true);
        
        if (!$decoded || !isset($decoded['user_id'])) {
            throw new Exception("Invalid payload");
        }
        
        return $decoded;
    } catch (Exception $e) {
        jsonResponse(['error' => 'Your session has expired or is invalid. Please log in again.'], 401);
    }
}
?>

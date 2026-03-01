<?php
// /api/services/create.php
session_start();
require_once '../config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();
$action = $_GET['action'] ?? null;
$data = json_decode(file_get_contents('php://input'), true);

if ($action === 'checkers') {
    if (empty($data['type']) || empty($data['amount'])) {
        jsonResponse(['error' => 'Please select a checker type and ensure the amount is correct.'], 400);
    }
    
    try {
        $pdo->beginTransaction();
        
        // Check balance
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$userData['user_id']]);
        $user = $stmt->fetch();
        
        if ($user['balance'] < $data['amount']) {
            throw new Exception("Insufficient balance to purchase this checker.");
        }
        
        // Deduct balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$data['amount'], $userData['user_id']]);
        
        // Create Checker entry (mocking serial/pin for now)
        $id = 'CHK-' . strtoupper(bin2hex(random_bytes(4)));
        $serial = 'SN' . rand(100000, 999999);
        $pin = rand(1000, 9999) . '-' . rand(1000, 9999) . '-' . rand(1000, 9999);
        
        $stmt = $pdo->prepare("INSERT INTO checkers (id, user_id, type, serial_number, pin_code, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $userData['user_id'], $data['type'], $serial, $pin, 'Valid']);
        
        // Log transaction
        $txId = 'TX-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$txId, $userData['user_id'], 'Purchase', $data['amount'], 'Completed', "Purchased " . $data['type'] . " Checker"]);
        
        $pdo->commit();
        jsonResponse(['message' => 'Checker purchased successfully! You can find your PIN in the Vault.', 'id' => $id]);
    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['error' => $e->getMessage()], 400);
    }
    exit;
}

if ($action === 'flyers') {
    if (empty($data['title']) || empty($data['plan_type'])) {
        jsonResponse(['error' => 'Please provide a title and select a design plan for your flyer.'], 400);
    }
    
    try {
        $id = 'FLY-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare("INSERT INTO flyer_orders (id, user_id, title, purpose, description, notes, whatsapp_number, email, plan_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $id,
            $userData['user_id'],
            $data['title'],
            $data['purpose'] ?? '',
            $data['description'] ?? '',
            $data['notes'] ?? '',
            $data['whatsapp_number'] ?? '',
            $data['email'] ?? '',
            $data['plan_type'],
            'pending'
        ]);
        jsonResponse(['message' => 'Flyer design order placed successfully! Our team will contact you shortly.', 'id' => $id]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to place flyer order: ' . $e->getMessage()], 500);
    }
    exit;
}

// Admin only for bundle creation
if (empty($userData['is_admin'])) {
    jsonResponse(['error' => 'Unauthorized access. Admin privileges required for this action.'], 403);
}

if (empty($data['id']) || empty($data['title']) || empty($data['price'])) {
    jsonResponse(['error' => 'Missing required fields for bundle creation.'], 400);
}

try {
    $stmt = $pdo->prepare("INSERT INTO bundles (id, title, category, price, licenses_remaining, total_licenses, description, rarity, is_flash_sale) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['id'],
        $data['title'],
        $data['category'] ?? 'MTN',
        $data['price'],
        $data['total_licenses'] ?? 1000,
        $data['total_licenses'] ?? 1000,
        $data['description'] ?? '',
        $data['rarity'] ?? 'Standard',
        $data['is_flash_sale'] ?? 0
    ]);
    jsonResponse(['message' => 'Service created successfully']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to create service: ' . $e->getMessage()], 500);
}
?>

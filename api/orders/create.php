<?php
// /api/orders/create.php
session_start();
require_once '../config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();
$userId = $userData['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['item_id']) || empty($data['amount'])) {
    jsonResponse(['error' => 'Incomplete order details. Please select an item and ensure the amount is correct.'], 400);
}

if (!is_numeric($data['amount']) || $data['amount'] <= 0) {
    jsonResponse(['error' => 'Invalid order amount.'], 400);
}

$pdo->beginTransaction();

try {
    // 1. Check balance if paying with wallet
    if ($data['payment_method'] === 'wallet') {
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || $user['balance'] < $data['amount']) {
            throw new Exception("Insufficient wallet balance. Please top up your account to complete this purchase.");
        }
        
        // Deduct balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$data['amount'], $userId]);
    }

    // 2. Create Order
    $orderId = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
    $status = ($data['payment_method'] === 'paystack') ? 'Pending' : 'Completed';
    
    $stmt = $pdo->prepare("INSERT INTO orders (id, user_id, item_id, item_type, beneficiary_phone, sender_phone, amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $orderId,
        $userId,
        $data['item_id'],
        $data['item_type'] ?? 'Bundle',
        $data['beneficiary_phone'] ?? null,
        $data['sender_phone'] ?? null,
        $data['amount'],
        $data['payment_method'],
        $status
    ]);

    // 3. Create Transaction record (only for wallet, Paystack will create its own on verification)
    if ($data['payment_method'] === 'wallet') {
        $txId = 'TX-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $txId,
            $userId,
            'Purchase',
            $data['amount'],
            'Completed',
            "Purchased " . ($data['item_name'] ?? 'Bundle')
        ]);
    }

    $pdo->commit();
    jsonResponse(['message' => 'Order placed successfully', 'order_id' => $orderId, 'status' => $status]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['error' => $e->getMessage()], 400);
}
?>

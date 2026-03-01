<?php
// /api/payments/verify.php
session_start();
require_once 'config.php';
require_once '../cors.php';

$reference = $_GET['reference'] ?? null;

if (!$reference) {
    jsonResponse(['error' => 'No reference provided'], 400);
}

$url = PAYSTACK_BASE_URL . "/transaction/verify/" . rawurlencode($reference);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
    "Cache-Control: no-cache",
]);

$result = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    jsonResponse(['error' => 'Curl Error: ' . $err], 500);
}

$response = json_decode($result, true);

if ($response['status'] && $response['data']['status'] === 'success') {
    $paymentData = $response['data'];
    $metadata = $paymentData['metadata'] ?? [];
    $amount = $paymentData['amount'] / 100; // Convert back from kobo/pesewas
    $userId = $metadata['user_id'] ?? null;
    $type = $metadata['type'] ?? 'Top-up'; // Default to top-up

    if (!$userId) {
        jsonResponse(['error' => 'User ID missing in metadata'], 400);
    }

    try {
        $pdo->beginTransaction();

        // Check if transaction already processed
        $stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = ?");
        $stmt->execute([$reference]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            jsonResponse(['status' => 'success', 'message' => 'Payment already processed']);
        }

        if ($type === 'Top-up') {
            // Update user balance
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$amount, $userId]);

            // Log transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $reference,
                $userId,
                'Top-up',
                $amount,
                'Completed',
                'Wallet top-up via Paystack'
            ]);
        } elseif ($type === 'Purchase') {
            // Log transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $reference,
                $userId,
                'Purchase',
                $amount,
                'Completed',
                $metadata['description'] ?? 'Purchase via Paystack'
            ]);

            // Update order status if order_id is provided
            if (!empty($metadata['order_id'])) {
                $stmt = $pdo->prepare("UPDATE orders SET status = 'Completed' WHERE id = ?");
                $stmt->execute([$metadata['order_id']]);
            }
        }

        $pdo->commit();
        jsonResponse(['status' => 'success', 'message' => 'Payment verified and processed', 'data' => $paymentData]);
    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Failed to process payment: ' . $e->getMessage()], 500);
    }
} else {
    jsonResponse(['status' => 'failed', 'message' => 'Payment verification failed'], 400);
}
?>

<?php
// /api/payments/webhook.php
session_start();
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit;
}

// Retrieve the request's body and parse it as JSON
$input = file_get_contents('php://input');
$event = json_decode($input);

// Verify the signature
$headers = getallheaders();
$signature = $headers['X-Paystack-Signature'] ?? $headers['x-paystack-signature'] ?? '';

if (!$signature || $signature !== hash_hmac('sha512', $input, PAYSTACK_SECRET_KEY)) {
    // This request is not from Paystack
    exit;
}

// Handle the event
switch($event->event) {
    case 'charge.success':
        $reference = $event->data->reference;
        $amount = $event->data->amount / 100;
        $metadata = (array)$event->data->metadata;
        $userId = $metadata['user_id'] ?? null;
        $type = $metadata['type'] ?? 'Top-up';

        if (!$userId) exit;

        try {
            $pdo->beginTransaction();

            // Check if transaction already processed
            $stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = ?");
            $stmt->execute([$reference]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                exit;
            }

            if ($type === 'Top-up') {
                $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$amount, $userId]);

                $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$reference, $userId, 'Top-up', $amount, 'Completed', 'Wallet top-up via Paystack (Webhook)']);
            } elseif ($type === 'Purchase') {
                $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$reference, $userId, 'Purchase', $amount, 'Completed', $metadata['description'] ?? 'Purchase via Paystack (Webhook)']);

                if (!empty($metadata['order_id'])) {
                    $stmt = $pdo->prepare("UPDATE orders SET status = 'Completed' WHERE id = ?");
                    $stmt->execute([$metadata['order_id']]);
                }
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
        break;
    
    case 'transfer.success':
        // Handle successful transfer
        break;
        
    case 'transfer.failed':
        // Handle failed transfer
        break;
}

// Respond with 200 OK to acknowledge receipt of the webhook
http_response_code(200);
?>

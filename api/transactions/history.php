<?php
// /api/transactions/history.php
session_start();
require_once '../config.php';
require_once '../cors.php';

$userData = verifyToken();
$userId = $userData['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    $data = json_decode(file_get_contents('php://input'), true);

    if ($action === 'topup') {
        if (empty($data['amount']) || empty($data['transaction_id'])) {
            jsonResponse(['error' => 'Please provide the top-up amount and transaction reference.'], 400);
        }

        try {
            $pdo->beginTransaction();
            
            // Update balance
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$data['amount'], $userId]);

            // Log transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['transaction_id'],
                $userId,
                'Top-up',
                $data['amount'],
                'Completed',
                'Wallet top-up via Paystack'
            ]);

            $pdo->commit();
            jsonResponse(['message' => 'Wallet topped up successfully! Your new balance is being updated.']);
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Failed to process top-up. Please contact support if your payment was successful.'], 500);
        }
    } elseif ($action === 'transfer') {
        if (empty($data['amount']) || empty($data['recipient_phone'])) {
            jsonResponse(['error' => 'Please provide the transfer amount and recipient phone number.'], 400);
        }

        try {
            $pdo->beginTransaction();

            // Check sender balance
            $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $sender = $stmt->fetch();

            if ($sender['balance'] < $data['amount']) {
                throw new Exception("Insufficient balance for this transfer.");
            }

            // Find recipient
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->execute([$data['recipient_phone']]);
            $recipient = $stmt->fetch();

            if (!$recipient) {
                throw new Exception("Recipient not found. Please check the phone number and try again.");
            }

            if ($recipient['id'] == $userId) {
                throw new Exception("You cannot transfer funds to yourself.");
            }

            // Deduct from sender
            $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
            $stmt->execute([$data['amount'], $userId]);

            // Add to recipient
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$data['amount'], $recipient['id']]);

            // Log for sender
            $txId = 'TX-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$txId, $userId, 'Transfer', $data['amount'], 'Completed', "Transfer to " . $data['recipient_phone']]);

            // Log for recipient
            $txIdR = 'TX-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $pdo->prepare("INSERT INTO transactions (id, user_id, type, amount, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$txIdR, $recipient['id'], 'Top-up', $data['amount'], 'Completed', "Received from " . $userData['email']]);

            $pdo->commit();
            jsonResponse(['message' => 'Transfer successful! Funds have been sent to ' . $data['recipient_phone']]);
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['error' => $e->getMessage()], 400);
        }
    } else {
        jsonResponse(['error' => 'Invalid action specified.'], 400);
    }
    exit;
}

try {
    if (!empty($userData['is_admin']) && isset($_GET['all'])) {
        $stmt = $pdo->query("SELECT t.*, u.email as user_email FROM transactions t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
    }
    $transactions = $stmt->fetchAll();
    jsonResponse($transactions);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Failed to fetch transactions'], 500);
}
?>

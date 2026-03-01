<?php
// /api/payments/initialize.php
    session_start();
require_once 'config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['amount']) || empty($data['email'])) {
    jsonResponse(['error' => 'Missing payment details'], 400);
}

$url = PAYSTACK_BASE_URL . "/transaction/initialize";
$fields = [
    'email' => $data['email'],
    'amount' => $data['amount'] * 100, // Paystack amount is in kobo/pesewas
    'callback_url' => $data['callback_url'] ?? null,
    'metadata' => $data['metadata'] ?? []
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
    "Cache-Control: no-cache",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    jsonResponse(['error' => 'Curl Error: ' . $err], 500);
}

jsonResponse(json_decode($result, true));
?>

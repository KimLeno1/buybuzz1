<?php
// /api/payments/config.php
session_start();
require_once '../config.php';

// Paystack specific config if needed beyond the main config
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');
?>

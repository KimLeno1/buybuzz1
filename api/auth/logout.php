<?php
// /api/auth/logout.php
require_once '../config.php';
require_once '../cors.php';

jsonResponse(['message' => 'Logged out successfully']);
?>
